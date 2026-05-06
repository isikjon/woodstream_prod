#!/usr/bin/env python3

from __future__ import annotations

import os
import re
import shutil
import subprocess
import sys
from pathlib import Path


LINE_PATTERN = re.compile(r"^\t(.+?) \(")


def run(*args: str) -> str:
    return subprocess.check_output(list(args), text=True, errors="ignore")


def copy_file(source: Path, destination: Path) -> None:
    destination.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(source, destination)


def run_checked(*args: str) -> None:
    subprocess.check_call(list(args))


def parse_php_info_value(output: str, key: str) -> str:
    pattern = re.compile(rf"^{re.escape(key)} => (.+?) =>", re.MULTILINE)
    match = pattern.search(output)
    return match.group(1).strip() if match else ""


def get_rpaths(binary: Path, executable_dir: Path) -> list[Path]:
    result: list[Path] = []
    lines = run("otool", "-l", str(binary)).splitlines()

    for index, line in enumerate(lines):
        if line.strip() != "cmd LC_RPATH":
            continue

        for probe in range(index + 1, min(index + 8, len(lines))):
            stripped = lines[probe].strip()
            if not stripped.startswith("path "):
                continue

            value = stripped.split("path ", 1)[1].split(" (offset", 1)[0]
            value = value.replace("@loader_path", str(binary.parent))
            value = value.replace("@executable_path", str(executable_dir))
            result.append(Path(value).resolve())
            break

    return result


def search_by_basename(name: str) -> Path | None:
    for root in (Path("/opt/homebrew"), Path("/usr/local")):
        if not root.exists():
            continue

        for candidate in root.rglob(name):
            if candidate.is_file():
                return candidate.resolve()

    return None


def resolve_dependency(dep: str, source: Path, executable_dir: Path) -> Path | None:
    if dep.startswith("/"):
        path = Path(dep)
        return path.resolve() if path.exists() else None

    if dep.startswith("@loader_path/"):
        candidate = (source.parent / dep.removeprefix("@loader_path/")).resolve()
        return candidate if candidate.exists() else search_by_basename(Path(dep).name)

    if dep.startswith("@executable_path/"):
        candidate = (executable_dir / dep.removeprefix("@executable_path/")).resolve()
        return candidate if candidate.exists() else search_by_basename(Path(dep).name)

    if dep.startswith("@rpath/"):
        suffix = dep.removeprefix("@rpath/")
        for rpath in get_rpaths(source, executable_dir):
            candidate = (rpath / suffix).resolve()
            if candidate.exists():
                return candidate
        return search_by_basename(Path(suffix).name)

    return search_by_basename(Path(dep).name)


def collect_dependencies(target_root: Path, php_binary: Path, extensions_dir: Path) -> int:
    lib_dir = target_root / "lib"
    executable_dir = target_root / "bin"
    queue: list[Path] = [php_binary]
    queue.extend(sorted(extensions_dir.glob("*.so")))
    seen: set[str] = set()

    while queue:
        current = queue.pop()
        try:
            lines = run("otool", "-L", str(current)).splitlines()[1:]
        except subprocess.CalledProcessError:
            continue

        for line in lines:
            match = LINE_PATTERN.match(line)
            if not match:
                continue

            dep = match.group(1)
            resolved = resolve_dependency(dep, current, executable_dir)
            if resolved is None or not resolved.exists():
                continue

            alias_name = Path(dep.replace("@loader_path/", "").replace("@executable_path/", "").replace("@rpath/", "")).name
            key = f"{resolved.resolve()}::{alias_name}"
            if key in seen:
                continue
            seen.add(key)

            destination = lib_dir / alias_name
            if not destination.exists():
                copy_file(resolved, destination)

            queue.append(destination)

    return len(seen)


def parse_dependencies(binary: Path) -> list[str]:
    lines = run("otool", "-L", str(binary)).splitlines()[1:]
    result: list[str] = []
    for line in lines:
        match = LINE_PATTERN.match(line)
        if match:
            result.append(match.group(1))
    return result


def runtime_reference(binary: Path, target_root: Path, alias_name: str) -> str:
    lib_dir = target_root / "lib"
    if binary.parent == target_root / "bin":
        return f"@executable_path/../lib/{alias_name}"
    if binary.parent == target_root / "extensions":
        return f"@loader_path/../lib/{alias_name}"
    if binary.parent == lib_dir:
        return f"@loader_path/{alias_name}"
    return f"@loader_path/{alias_name}"


def patch_runtime_links(target_root: Path) -> None:
    lib_dir = target_root / "lib"
    bin_dir = target_root / "bin"
    extensions_dir = target_root / "extensions"

    binaries: list[Path] = [bin_dir / "php"]
    binaries.extend(sorted(extensions_dir.glob("*.so")))
    binaries.extend(sorted(lib_dir.iterdir()))

    for library in sorted(lib_dir.iterdir()):
        if library.is_file():
            run_checked(
                "install_name_tool",
                "-id",
                f"@loader_path/{library.name}",
                str(library),
            )

    for binary in binaries:
        if not binary.exists() or not binary.is_file():
            continue

        for dep in parse_dependencies(binary):
            resolved = resolve_dependency(dep, binary, bin_dir)
            if resolved is None:
                continue

            alias_name = Path(
                dep.replace("@loader_path/", "")
                .replace("@executable_path/", "")
                .replace("@rpath/", "")
            ).name
            bundled = lib_dir / alias_name
            if not bundled.exists():
                continue

            target_ref = runtime_reference(binary, target_root, alias_name)
            if dep == target_ref:
                continue

            run_checked(
                "install_name_tool",
                "-change",
                dep,
                target_ref,
                str(binary),
            )


def patch_php_ini(ini_path: Path, extensions_dir: Path) -> None:
    original = ini_path.read_text()
    patched = original + "\n; woodstream bundled runtime overrides\n"
    patched += f'extension_dir = "{extensions_dir}"\n'
    ini_path.write_text(patched)


def main() -> int:
    if len(sys.argv) < 2:
        print("Usage: build-portable-php-runtime.py <target-dir> [php-binary]", file=sys.stderr)
        return 1

    target_root = Path(sys.argv[1]).resolve()
    source_php = Path(sys.argv[2]).resolve() if len(sys.argv) >= 3 else Path(shutil.which("php") or "")

    if not source_php.exists():
        print("PHP binary not found.", file=sys.stderr)
        return 1

    php_config = source_php.parent / "php-config"
    if not php_config.exists():
        php_config_name = shutil.which("php-config")
        php_config = Path(php_config_name).resolve() if php_config_name else Path("")

    php_ini_output = run(str(source_php), "--ini")
    php_info_output = run(str(source_php), "-i")

    source_ini_dir = Path(
        php_ini_output
        .split("Loaded Configuration File:")[1]
        .splitlines()[0]
        .strip()
        .strip('"')
    )
    extension_dir_value = parse_php_info_value(php_info_output, "extension_dir")
    if not extension_dir_value and php_config.exists():
        extension_dir_value = run(str(php_config), "--extension-dir").strip()
    source_ext_dir = Path(extension_dir_value) if extension_dir_value else Path("")

    if not source_ini_dir.exists():
        print("Unable to resolve php.ini.", file=sys.stderr)
        return 1

    if target_root.exists():
        shutil.rmtree(target_root)

    (target_root / "bin").mkdir(parents=True, exist_ok=True)
    (target_root / "lib").mkdir(parents=True, exist_ok=True)
    (target_root / "etc").mkdir(parents=True, exist_ok=True)
    (target_root / "extensions").mkdir(parents=True, exist_ok=True)

    copy_file(source_php, target_root / "bin" / "php")
    copy_file(source_ini_dir, target_root / "etc" / "php.ini")

    if source_ext_dir.exists():
        for item in source_ext_dir.iterdir():
            if item.is_file():
                copy_file(item, target_root / "extensions" / item.name)

    copied = collect_dependencies(
        target_root,
        target_root / "bin" / "php",
        target_root / "extensions",
    )
    patch_runtime_links(target_root)

    patch_php_ini(target_root / "etc" / "php.ini", target_root / "extensions")

    print(f"Portable PHP runtime prepared at {target_root}")
    print(f"PHP binary: {source_php}")
    print(f"php.ini: {source_ini_dir}")
    print(f"Extension dir: {source_ext_dir}")
    print(f"Dependency aliases copied: {copied}")

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
