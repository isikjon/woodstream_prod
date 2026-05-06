<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Blog;

class BlogController extends Controller
{
    public function index()
    {
        $blogs = Blog::publicBlog()
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        $tags = Blog::publicBlog()
            ->whereNotNull('tags')
            ->where('tags', '!=', '')
            ->get()
            ->pluck('tags')
            ->flatMap(function($tags) {
                return explode(',', $tags);
            })
            ->map(function($tag) {
                return trim(html_entity_decode($tag, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            })
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('blog.index', compact('blogs', 'tags'));
    }

    public function show($slug)
    {
        $blog = Blog::publicBlog()
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedBlogs = Blog::publicBlog()
            ->where('id', '!=', $blog->id)
            ->orderBy('created_at', 'desc')
            ->limit(4)
            ->get();

        return view('blog.show', compact('blog', 'relatedBlogs'));
    }
}
