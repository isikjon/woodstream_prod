document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = sessionStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.body.classList.add('dark');
        const headerTheme = document.querySelector('.header__theme');
        const headerMenuTheme = document.querySelector('.header-menu__contacts-item--theme');
        if (headerTheme) headerTheme.querySelector('.header__theme-mode').textContent = 'Тёмная';
        if (headerMenuTheme) headerMenuTheme.querySelector('span').textContent = 'Тёмная';
    }
    
    // header
    const headerCatalog = document.querySelector('.header__catalog');
    const headerCatalogModal = document.querySelector('.header-catalog__modal');
    const headerCatalogClose = document.querySelector('.header-catalog__modal-close');
    
    if (headerCatalog && headerCatalogModal) {
        headerCatalog.addEventListener('click', (e) => {
            e.preventDefault();
            const isOpen = headerCatalogModal.classList.contains('header-catalog__modal--show');
            if (isOpen) {
                headerCatalogModal.classList.remove('header-catalog__modal--show');
                document.body.style.overflow = '';
            } else {
                headerCatalogModal.classList.add('header-catalog__modal--show');
                document.body.style.overflow = 'hidden';
            }
        });

        if (headerCatalogClose) {
            headerCatalogClose.addEventListener('click', (e) => {
                e.preventDefault();
                headerCatalogModal.classList.remove('header-catalog__modal--show');
                document.body.style.overflow = '';
            });
        }
    }

    // menu
    const headerBurger = document.querySelector('.header__burger');
    const headerMenu = document.querySelector('.header-menu');
    const headerMenuClose = document.querySelector('.header-menu__close');
    headerMenuClose.addEventListener('click', (e) => {
        e.preventDefault();
        headerMenu.classList.remove('header-menu--show');
    });
    headerBurger.addEventListener('click', (e) => {
        e.preventDefault();
        headerMenu.classList.add('header-menu--show');
    });


    // header nav more
    const headerNavMore = document.querySelector('.header__nav-more');
    const headerNavList = document.querySelector('.header__nav-dropdown-list');
    headerNavMore.addEventListener('click', () => {
        if (window.innerWidth <= 1190) {
            headerNavMore.classList.toggle('header__nav-more--active');
            headerNavList.classList.toggle('header__nav-dropdown-list--show');
        }
    });

    // modal theme
    const headerTheme = document.querySelector('.header__theme');
    const modalTheme = document.querySelector('.modal-theme');
    const modalThemeClose = document.querySelector('.modal-theme__close');
    const headerMenuTheme = document.querySelector('.header-menu__contacts-item--theme');
    const themeLight = document.querySelector('.modal-theme__item--light');
    const themeDark = document.querySelector('.modal-theme__item--dark');
    headerTheme.addEventListener('click', (e) => {
        e.preventDefault();
        modalTheme.classList.add('modal--show');
    });

    headerMenuTheme.addEventListener('click', (e) => {
        e.preventDefault();
        modalTheme.classList.add('modal--show');
    });

    modalThemeClose.addEventListener('click', (e) => {
        e.preventDefault();
        modalTheme.classList.remove('modal--show');
    });

    themeLight.addEventListener('click', (e) => {
        e.preventDefault();
        modalTheme.classList.remove('modal--show');
        document.body.classList.remove('dark');
        headerTheme.querySelector('.header__theme-mode').textContent = 'Светлая';
        headerMenuTheme.querySelector('span').textContent = 'Светлая';
        sessionStorage.setItem('theme', 'light');
    });

    themeDark.addEventListener('click', (e) => {
        e.preventDefault();
        modalTheme.classList.remove('modal--show');
        document.body.classList.add('dark');
        headerTheme.querySelector('.header__theme-mode').textContent = 'Тёмная';
        headerMenuTheme.querySelector('span').textContent = 'Тёмная';
        sessionStorage.setItem('theme', 'dark');
    });

    const antiqueSwiper = new Swiper('.antique-swiper .swiper', {
        slidesPerView: 2.5,
        spaceBetween: 24,
        navigation: {
            nextEl: '.antique-button__next',
        },
        loop: true,

        breakpoints: {
            1: {
                slidesPerView: 1.8,
                spaceBetween: 12,
            },
            1191: {
                slidesPerView: 2.5,
                spaceBetween: 24,
            }
        },
    });

    // weekly show all
    const weeklyAll = document.querySelector('.weekly-all');
    const weeklyGrid = document.querySelector('.weekly-grid');

    if (weeklyGrid) {
        weeklyAll.addEventListener('click', () => {
            weeklyGrid.classList.toggle('weekly-grid--all');
            if (weeklyGrid.classList.contains('weekly-grid--all')) {
                weeklyAll.querySelector('span').textContent = 'Скрыть';
                weeklyAll.classList.add('weekly-all--active');
            } else {
                weeklyAll.querySelector('span').textContent = 'Показать ещё';
                weeklyAll.classList.remove('weekly-all--active');
            }
        });
    }

    const interiorSwiper = new Swiper('.interior-swiper .swiper', {
        slidesPerView: "auto",
        spaceBetween: 34,
        navigation: {
            nextEl: '.interior-button__next',
        },
        loop: true,
        breakpoints: {
            1: {
                spaceBetween: 16,
            },
            1191: {
                spaceBetween: 34,
            }
        },
    });

    document.querySelectorAll("img").forEach(img => {
        if (!img.hasAttribute("loading")) {
            img.setAttribute("loading", "lazy");
        }
    });

    // footer accordion
    const items = document.querySelectorAll(".footer-accordion__item");

    items.forEach(item => {
        const header = item.querySelector(".footer-accordion__header");

        header.addEventListener("click", () => {
            // 🔹 Agar faqat bitta accordion ochilsin desang, pastdagi kodni ishlat:
            items.forEach(i => {
                if (i !== item) {
                    i.classList.remove("footer-accordion__item--active");
                }
            });

            // 🔹 Bosilgan itemni toggle qilish
            item.classList.toggle("footer-accordion__item--active");
        });
    });

    const accordionItems = document.querySelectorAll(".accordion__item");

    if (accordionItems.length > 0) {
        accordionItems.forEach(item => {
            const header = item.querySelector(".accordion__header");
            
            if (header) {
                header.addEventListener("click", function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const isActive = item.classList.contains("accordion__item--active");
                    
                    accordionItems.forEach(i => {
                        i.classList.remove("accordion__item--active");
                    });
                    
                    if (!isActive) {
                        item.classList.add("accordion__item--active");
                    }
                });
            }
        });
    }

    // filter accordion
    const filterItems = document.querySelectorAll(".catalog-filter__item");

    if (filterItems.length > 0) {
        filterItems.forEach(item => {
            const header = item.querySelector(".catalog-filter__head");

            header.addEventListener("click", () => {
                // 🔹 Bosilgan itemni toggle qilish
                item.classList.toggle("catalog-filter__item--active");
            });
        });
    }


    const catalogFilterMore = document.querySelectorAll('.catalog-filter__more');

    if (catalogFilterMore.length > 0) {
        catalogFilterMore.forEach(item => {
            const catalogFilterLabel = item.parentElement.querySelectorAll('.catalog-filter__label');
            item.addEventListener('click', (e) => {
                e.preventDefault();
                item.classList.toggle('catalog-filter__more--active');
                catalogFilterLabel.forEach(label => {
                    label.classList.toggle('catalog-filter__label--active');
                });

                if (item.classList.contains('catalog-filter__more--active')) {
                    item.querySelector('span').textContent = 'Скрыть';
                } else {
                    item.querySelector('span').textContent = 'Показать ещё';
                }
            });
        });
    }

    // Подсветка кнопок фильтра при изменении
    const catalogForm = document.querySelector('.catalog-filter');
    if (catalogForm) {
        const filterButtons = catalogForm.querySelector('.catalog-filter__buttons');
        const applyButton = catalogForm.querySelector('.catalog-filter__apply');
        const allInputs = catalogForm.querySelectorAll('input[type="checkbox"]');
        
        if (filterButtons && applyButton && allInputs.length > 0) {
            allInputs.forEach(input => {
                input.addEventListener('change', () => {
                    // Подсвечиваем кнопку "Применить"
                    applyButton.style.animation = 'pulse 0.6s ease-in-out';
                    applyButton.style.transform = 'scale(1.02)';
                    applyButton.style.boxShadow = '0 8px 24px rgba(251, 191, 36, 0.4)';
                    
                    setTimeout(() => {
                        applyButton.style.animation = '';
                        applyButton.style.transform = '';
                        applyButton.style.boxShadow = '';
                    }, 600);
                });
            });
        }
    }


    // product swiper
    const productThumbsEl = document.querySelector(".product-thumbs");
    const productSwiperEl = document.querySelector(".product-swiper");
    
    if (productThumbsEl && productSwiperEl) {
        let productThumbs = new Swiper(".product-thumbs", {
            spaceBetween: 10,
            slidesPerView: 5,
            loop: true,
            breakpoints: {
                1: {
                    spaceBetween: 8,
                },
                1191: {
                    spaceBetween: 10,
                }
            },
        });
        let productSwiper = new Swiper(".product-swiper", {
            spaceBetween: 10,
            loop: true,
            navigation: {
                nextEl: ".product-swiper__next",
                prevEl: ".product-swiper__prev",
            },
            pagination: {
                el: ".product-swiper__pagination",
                clickable: true,
            },
            thumbs: {
                swiper: productThumbs,
            },
        });
    }

    // similar swiper
    const similarSwiperEl = document.querySelector('.similar-swiper .swiper');
    if (similarSwiperEl) {
        const similarSwiper = new Swiper('.similar-swiper .swiper', {
            slidesPerView: 2.5,
            spaceBetween: 24,
            navigation: {
                nextEl: '.similar-button__next',
                prevEl: '.similar-button__prev',
            },
            loop: true,
            breakpoints: {
                1: {
                    slidesPerView: 1.8,
                    spaceBetween: 12,
                },
                1191: {
                    slidesPerView: 4,
                    spaceBetween: 29,
                }
            },
        });
    }

    const catalogFilterOpener = document.querySelector('.catalog-filter__opener');
    const catalogFilter = document.querySelector('.catalog-filter');
    const catalogFilterClose = document.querySelectorAll('.catalog-filter__close');

    if (catalogFilterOpener && catalogFilter && catalogFilterClose.length > 0) {
        catalogFilterClose.forEach(item => {
            item.addEventListener('click', () => {
                catalogFilter.classList.remove('catalog-filter--active');
            })
        })
        catalogFilterOpener.addEventListener('click', () => {
            catalogFilter.classList.add('catalog-filter--active');
        });
    }

    // Modal system with queue and session storage
    const modalInfo = document.querySelector('.modal-info');
    const promoModals = document.querySelectorAll('.modal-promo');
    const allModals = [];
    
    if (modalInfo) allModals.push(modalInfo);
    promoModals.forEach(modal => allModals.push(modal));
    
    if (allModals.length > 0) {
        let currentModalIndex = 0;
        
        function getClosedModals() {
            const closedData = sessionStorage.getItem('closed_modals');
            return closedData ? JSON.parse(closedData) : [];
        }
        
        function markModalAsClosed(modalId) {
            const closedModals = getClosedModals();
            if (!closedModals.includes(modalId)) {
                closedModals.push(modalId);
                sessionStorage.setItem('closed_modals', JSON.stringify(closedModals));
            }
        }
        
        function shouldShowModal(modal) {
            const modalId = modal.dataset.modalId;
            const closedModals = getClosedModals();
            return !closedModals.includes(modalId);
        }
        
        function showNextModal() {
            if (currentModalIndex >= allModals.length) return;
            
            const modal = allModals[currentModalIndex];
            const isActive = modal.dataset.active === 'true';
            const delay = parseInt(modal.dataset.delay || 0) * 1000;
            
            if (isActive && shouldShowModal(modal)) {
                setTimeout(() => {
                    modal.classList.add('modal--show');
                }, delay);
            } else {
                currentModalIndex++;
                showNextModal();
            }
        }
        
        // Обработчик для modal-info
        if (modalInfo) {
            const closeBtn = modalInfo.querySelector('.modal-info__close');
            const modalId = modalInfo.dataset.modalId;
            
            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    modalInfo.classList.remove('modal--show');
                    markModalAsClosed(modalId);
                    
                    currentModalIndex++;
                    setTimeout(() => showNextModal(), 500);
                });
            }
            
            window.addEventListener('click', (e) => {
                if (e.target === modalInfo) {
                    modalInfo.classList.remove('modal--show');
                    markModalAsClosed(modalId);
                    
                    currentModalIndex++;
                    setTimeout(() => showNextModal(), 500);
                }
            });
        }
        
        // Обработчики для promo модалок
        promoModals.forEach((modal) => {
            const closeBtn = modal.querySelector('.modal-close');
            const modalBody = modal.querySelector('.modal-promo__body');
            const modalId = modal.dataset.modalId;
            
            if (closeBtn) {
                closeBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    modal.classList.remove('modal--show');
                    markModalAsClosed(modalId);
                    
                    currentModalIndex++;
                    setTimeout(() => showNextModal(), 500);
                });
            }
            
            if (modalBody && modalBody.tagName === 'A') {
                modalBody.addEventListener('click', (e) => {
                    const isCloseBtn = e.target.closest('.modal-close');
                    if (isCloseBtn) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                });
            }
            
            window.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('modal--show');
                    markModalAsClosed(modalId);
                    
                    currentModalIndex++;
                    setTimeout(() => showNextModal(), 500);
                }
            });
        });
        
        showNextModal();
    }

    const header = document.querySelector('.header');

    window.addEventListener('scroll', () => {
        if (window.scrollY > 30) {
            header.classList.add('header--scroll');
        } else {
            header.classList.remove('header--scroll');
        }
    });

    // modal login

    const openLogin = document.querySelector('.header__login');
    const modalLogin = document.querySelector('.modal-login');
    const modalLoginClose = document.querySelector('.modal-login__close');
    const adminLoginForm = document.getElementById('admin-login-form');

    if (modalLogin && modalLoginClose) {
        modalLoginClose.addEventListener('click', (e) => {
            e.preventDefault();
            modalLogin.classList.remove('modal--show');
        });

        if (openLogin) {
        openLogin.addEventListener('click', (e) => {
            e.preventDefault();
                
                if (openLogin.classList.contains('header__logout')) {
                    fetch('/auth/logout', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.location.reload();
                        }
                    });
                } else {
            modalLogin.classList.add('modal--show');
                }
        });
        }

        window.addEventListener('click', (e) => {
            if (e.target === modalLogin) {
                modalLogin.classList.remove('modal--show');
            }
        });
    }

    if (adminLoginForm) {
        adminLoginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            
            const formData = new FormData(adminLoginForm);
            const errorDiv = modalLogin.querySelector('.modal-error');
            
            console.log('[AUTH] Sending login request...');
            
            fetch('/auth/login', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            })
            .then(response => {
                console.log('[AUTH] Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('[AUTH] Response data:', data);
                if (data.success) {
                    if (data.is_admin) {
                        console.log('[AUTH] Admin login successful, reloading...');
                        setTimeout(() => {
                            window.location.href = window.location.href;
                        }, 500);
                    } else {
                        errorDiv.textContent = 'У вас нет прав администратора';
                        errorDiv.style.display = 'block';
                    }
                } else {
                    errorDiv.textContent = data.message || 'Ошибка входа';
                    errorDiv.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('[AUTH] Error:', error);
                errorDiv.textContent = 'Произошла ошибка. Попробуйте еще раз.';
                errorDiv.style.display = 'block';
            });
        });
    }

    // phone mask
    const phoneInput = document.querySelector('input[type="tel"]');
    if (phoneInput) {
    phoneInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        
        if (value.length === 0) {
            e.target.value = '';
            validateField(e.target);
            return;
        }
        
        if (value[0] === '7' || value[0] === '8') {
            value = value.substring(1);
        }
        
        if (value.length > 10) {
            value = value.substring(0, 10);
        }
        
        let formattedValue = '+7';
        
        if (value.length > 0) {
            formattedValue += ' (' + value.substring(0, 3);
        }
        if (value.length > 3) {
            formattedValue += ') ' + value.substring(3, 6);
        }
        if (value.length > 6) {
            formattedValue += '-' + value.substring(6, 8);
        }
        if (value.length > 8) {
            formattedValue += '-' + value.substring(8, 10);
        }
        
        e.target.value = formattedValue;
        validateField(e.target);
    });

    phoneInput.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && e.target.value === '+7 ') {
            e.preventDefault();
            e.target.value = '';
            validateField(e.target);
        }
    });

    phoneInput.addEventListener('focus', function(e) {
        if (e.target.value === '') {
            e.target.value = '+7 ';
        }
    });

    phoneInput.addEventListener('blur', function(e) {
        validateField(e.target);
    });
    }

    // field validation
    function validateField(field) {
        field.classList.remove('valid', 'invalid');
        
        if (field.value.trim() === '') {
            return;
        }
        
        if (field.checkValidity()) {
            field.classList.add('valid');
        } else {
            field.classList.add('invalid');
        }
    }

    // validate all form inputs
    const formInputs = document.querySelectorAll('.modal-input');
    formInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            validateField(e.target);
        });
        
        input.addEventListener('blur', function(e) {
            validateField(e.target);
        });
    });


    const modalSuccess = document.querySelector('.modal-success');
    const modalSuccessClose = document.querySelector('.modal-success__close');
    const modalSuccessBtn = document.querySelector('.modal-success__btn');
    if (modalSuccess && modalSuccessClose) {
        modalSuccessClose.addEventListener('click', (e) => {
            e.preventDefault();
            modalSuccess.style.display = 'none';
            modalSuccess.style.opacity = '0';
            modalSuccess.style.visibility = 'hidden';
            modalSuccess.classList.remove('modal--active');
            document.body.style.overflow = 'auto';
        });

        modalSuccessBtn.addEventListener('click', (e) => {
            e.preventDefault();
            modalSuccess.style.display = 'none';
            modalSuccess.style.opacity = '0';
            modalSuccess.style.visibility = 'hidden';
            modalSuccess.classList.remove('modal--active');
            document.body.style.overflow = 'auto';
        });

        window.addEventListener('click', (e) => {
            if (e.target === modalSuccess) {
                modalSuccess.style.display = 'none';
                modalSuccess.style.opacity = '0';
                modalSuccess.style.visibility = 'hidden';
                modalSuccess.classList.remove('modal--active');
                document.body.style.overflow = 'auto';
            }
        });
    }

    const searchInput = document.querySelector('.header__search-input');
    const searchForm = document.querySelector('.header__search');
    const searchClearBtn = document.querySelector('.header__search-clear');
    
    console.log('[SEARCH DEBUG] searchInput:', searchInput);
    console.log('[SEARCH DEBUG] searchForm:', searchForm);
    console.log('[SEARCH DEBUG] searchClearBtn:', searchClearBtn);
    
    const searchResults = document.createElement('div');
    searchResults.className = 'search-results';
    
    function updateClearButtonVisibility() {
        console.log('[CLEAR BTN] updateClearButtonVisibility called');
        console.log('[CLEAR BTN] searchClearBtn:', searchClearBtn);
        console.log('[CLEAR BTN] searchInput:', searchInput);
        if (searchClearBtn && searchInput) {
            console.log('[CLEAR BTN] Input value:', searchInput.value);
            console.log('[CLEAR BTN] Input value length:', searchInput.value.trim().length);
            if (searchInput.value.trim().length > 0) {
                console.log('[CLEAR BTN] Adding visible class');
                searchClearBtn.classList.add('visible');
            } else {
                console.log('[CLEAR BTN] Removing visible class');
                searchClearBtn.classList.remove('visible');
            }
            console.log('[CLEAR BTN] Button classes after:', searchClearBtn.className);
        } else {
            console.log('[CLEAR BTN] searchClearBtn or searchInput is null!');
        }
    }
    
    if (searchClearBtn) {
        searchClearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            searchInput.value = '';
            searchInput.focus();
            updateClearButtonVisibility();
            if (searchResults) {
                searchResults.style.display = 'none';
            }
        });
    }
    
    if (searchInput && searchForm) {
        searchForm.appendChild(searchResults);
        console.log('[SEARCH DEBUG] Search elements initialized successfully');
        
        updateClearButtonVisibility();
        
        let searchTimeout;
        let selectedIndex = -1;
        let results = [];
        let popularQueries = [];
        let isPopularMode = false;
        
        function loadPopularQueries() {
            console.log('[SEARCH DEBUG] loadPopularQueries() called');
            fetch('/search/popular')
                .then(response => {
                    console.log('[SEARCH DEBUG] /search/popular response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('[SEARCH DEBUG] /search/popular data received:', data);
                    console.log('[SEARCH DEBUG] Data type:', typeof data);
                    console.log('[SEARCH DEBUG] Is array:', Array.isArray(data));
                    console.log('[SEARCH DEBUG] Data length:', Array.isArray(data) ? data.length : 'N/A');
                    popularQueries = Array.isArray(data) ? data : [];
                    console.log('[SEARCH DEBUG] popularQueries after assignment:', popularQueries);
                })
                .catch(err => {
                    console.error('[SEARCH DEBUG] Popular queries error:', err);
                    popularQueries = [];
                });
        }
        
        loadPopularQueries();
        
        function displayPopularQueries() {
            console.log('[SEARCH DEBUG] displayPopularQueries() called');
            console.log('[SEARCH DEBUG] popularQueries:', popularQueries);
            console.log('[SEARCH DEBUG] Is array:', Array.isArray(popularQueries));
            console.log('[SEARCH DEBUG] Length:', Array.isArray(popularQueries) ? popularQueries.length : 'N/A');
            
            if (!Array.isArray(popularQueries) || popularQueries.length === 0) {
                console.log('[SEARCH DEBUG] displayPopularQueries() - early return, no data');
                return;
            }
            
            isPopularMode = true;
            selectedIndex = -1;
            
            const popularHTML = `
                <div class="search-popular">
                    <h3 class="search-popular-title">Часто ищут</h3>
                    <div class="search-popular-list">
                        ${popularQueries.map((item, index) => {
                            const statusClass = item.status === 'Продан' ? 'sold' : '';
                            return `
                                <a href="${item.url}" class="search-popular-item" data-index="${index}" data-product-id="${item.id}">
                                    <div class="search-popular-item__content">
                                        ${item.image ? `<div class="search-popular-item__image"><img src="${item.image}" alt="${item.name}"></div>` : ''}
                                        <div class="search-popular-item__info">
                                            <div class="search-popular-item__name">${item.name}</div>
                                            <div class="search-popular-item__meta">
                                                ${item.code ? `<span class="search-popular-item__code">Арт: ${item.code}</span>` : ''}
                                                <span class="search-popular-item__status ${statusClass}">${item.status}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="search-popular-item__price">${item.price}</div>
                                </a>
                            `;
                        }).join('')}
                    </div>
                </div>
            `;
            
            console.log('[SEARCH DEBUG] Setting searchResults HTML and displaying');
            console.log('[SEARCH DEBUG] searchResults element:', searchResults);
            console.log('[SEARCH DEBUG] searchResults.style.display before:', searchResults.style.display);
            console.log('[SEARCH DEBUG] searchResults offsetParent:', searchResults.offsetParent);
            console.log('[SEARCH DEBUG] searchResults computed style display:', window.getComputedStyle(searchResults).display);
            console.log('[SEARCH DEBUG] searchResults parent:', searchResults.parentElement);
            console.log('[SEARCH DEBUG] searchResults isConnected:', searchResults.isConnected);
            
            searchResults.innerHTML = popularHTML;
            searchResults.style.display = 'block';
            
            console.log('[SEARCH DEBUG] searchResults.style.display after:', searchResults.style.display);
            console.log('[SEARCH DEBUG] searchResults.innerHTML length:', searchResults.innerHTML.length);
            console.log('[SEARCH DEBUG] searchResults computed style display after:', window.getComputedStyle(searchResults).display);
            console.log('[SEARCH DEBUG] searchResults offsetHeight:', searchResults.offsetHeight);
            console.log('[SEARCH DEBUG] searchResults offsetWidth:', searchResults.offsetWidth);
            
            document.querySelectorAll('.search-popular-item').forEach(item => {
                item.addEventListener('mouseenter', function() {
                    selectedIndex = parseInt(this.dataset.index);
                    highlightPopularResult();
                });
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const productId = this.dataset.productId;
                    if (productId) {
                        fetch('/search/log-click', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            },
                            body: JSON.stringify({ product_id: productId })
                        }).catch(() => {});
                    }
                    window.location.href = this.href;
                });
            });
        }
        
        function highlightPopularResult() {
            const items = searchResults.querySelectorAll('.search-popular-item');
            items.forEach((item, index) => {
                if (index === selectedIndex) {
                    item.classList.add('active');
                } else {
                    item.classList.remove('active');
                }
            });
        }
        
        searchInput.addEventListener('focus', function(e) {
            console.log('[SEARCH DEBUG] searchInput focus event triggered');
            const query = e.target.value.trim();
            console.log('[SEARCH DEBUG] Query on focus:', query);
            if (query.length === 0) {
                console.log('[SEARCH DEBUG] Query is empty, calling displayPopularQueries()');
                displayPopularQueries();
            }
        });
        
        searchInput.addEventListener('click', function(e) {
            console.log('[SEARCH DEBUG] searchInput click event triggered');
            const query = e.target.value.trim();
            console.log('[SEARCH DEBUG] Query on click:', query);
            if (query.length === 0) {
                console.log('[SEARCH DEBUG] Query is empty on click, calling displayPopularQueries()');
                displayPopularQueries();
            }
        });
        
        if (searchForm) {
            searchForm.addEventListener('click', function(e) {
                console.log('[SEARCH DEBUG] searchForm click event triggered');
                console.log('[SEARCH DEBUG] Click target:', e.target);
                console.log('[SEARCH DEBUG] searchInput:', searchInput);
                if (e.target === searchInput || searchForm.contains(searchInput) && searchForm.contains(e.target)) {
                    console.log('[SEARCH DEBUG] Click inside search form');
                    const query = searchInput.value.trim();
                    if (query.length === 0) {
                        console.log('[SEARCH DEBUG] Query is empty on form click, calling displayPopularQueries()');
                        displayPopularQueries();
                    }
                }
            });
        }
        
        searchInput.addEventListener('input', function(e) {
            console.log('[SEARCH DEBUG] searchInput input event triggered');
            const query = e.target.value.trim();
            console.log('[SEARCH DEBUG] Query on input:', query);
            
            updateClearButtonVisibility();
            clearTimeout(searchTimeout);
            isPopularMode = false;
            
            if (query.length < 2) {
                if (query.length === 0) {
                    console.log('[SEARCH DEBUG] Query is empty, calling displayPopularQueries()');
                    displayPopularQueries();
                } else {
                    console.log('[SEARCH DEBUG] Query too short, hiding results');
                    searchResults.style.display = 'none';
                }
                return;
            }
            
            searchResults.innerHTML = '<div class="search-results-loading">Поиск...</div>';
            searchResults.style.display = 'block';
            
            searchTimeout = setTimeout(() => {
                fetch(`/search/autocomplete?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        results = data;
                        selectedIndex = -1;
                        displayResults(data);
                    })
                    .catch(err => {
                        console.error('Search error:', err);
                        searchResults.innerHTML = '<div class="search-results-empty">Ошибка поиска</div>';
                    });
            }, 300);
        });
        
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const query = searchInput.value.trim();
                if (query.length >= 2) {
                    e.preventDefault();
                    window.location.href = `/search?q=${encodeURIComponent(query)}`;
                }
                return;
            }

            if (!searchResults.style.display || searchResults.style.display === 'none') {
                return;
            }
            
            if (isPopularMode) {
                const popularItems = searchResults.querySelectorAll('.search-popular-item');
                const maxIndex = popularItems.length - 1;
                
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = Math.min(selectedIndex + 1, maxIndex);
                    highlightPopularResult();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = Math.max(selectedIndex - 1, -1);
                    highlightPopularResult();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (selectedIndex >= 0 && popularItems[selectedIndex]) {
                        window.location.href = popularItems[selectedIndex].href;
                    } else if (popularItems.length > 0) {
                        window.location.href = popularItems[0].href;
                    }
                } else if (e.key === 'Escape') {
                    searchResults.style.display = 'none';
                    selectedIndex = -1;
                }
                return;
            }
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedIndex = Math.min(selectedIndex + 1, results.length - 1);
                highlightResult();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedIndex = Math.max(selectedIndex - 1, -1);
                highlightResult();
            } else if (e.key === 'Escape') {
                searchResults.style.display = 'none';
                selectedIndex = -1;
            }
        });
        
        searchForm.addEventListener('submit', function(e) {
            const query = searchInput.value.trim();
            if (query.length < 2) {
                e.preventDefault();
            }
            searchResults.style.display = 'none';
        });
        
        function displayResults(data) {
            if (data.length === 0) {
                searchResults.innerHTML = '<div class="search-results-empty">Ничего не найдено</div>';
                searchResults.style.display = 'block';
                return;
            }
            
            searchResults.innerHTML = data.map((item, index) => {
                const statusClass = item.status === 'Продан' ? 'sold' : '';
                return `
                    <a href="${item.url}" class="search-result-item" data-index="${index}" data-product-id="${item.id}">
                        <div class="search-result-content">
                            <div class="search-result-name">${item.name}</div>
                            <div class="search-result-meta">
                                ${item.code ? `<span class="search-result-code">Арт: ${item.code}</span>` : ''}
                                <span class="search-result-status ${statusClass}">${item.status}</span>
                            </div>
                        </div>
                        <div class="search-result-price">${item.price}</div>
                    </a>
                `;
            }).join('');
            
            searchResults.style.display = 'block';
            
            document.querySelectorAll('.search-result-item').forEach(item => {
                item.addEventListener('mouseenter', function() {
                    selectedIndex = parseInt(this.dataset.index);
                    highlightResult();
                });
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const productId = this.dataset.productId;
                    if (productId) {
                        fetch('/search/log-click', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            },
                            body: JSON.stringify({ product_id: productId })
                        }).catch(() => {});
                    }
                    window.location.href = this.href;
                });
            });
        }
        
        function highlightResult() {
            const items = searchResults.querySelectorAll('.search-result-item');
            items.forEach((item, index) => {
                if (index === selectedIndex) {
                    item.classList.add('active');
                } else {
                    item.classList.remove('active');
                }
            });
        }
        
        document.addEventListener('click', function(e) {
            if (!searchForm.contains(e.target)) {
                searchResults.style.display = 'none';
                selectedIndex = -1;
            }
        });
    }

    // Product additions request buttons
    const requestButtons = document.querySelectorAll('.product-additions__btn--request');
    const productForm = document.querySelector('.product-form');
    
    if (requestButtons.length > 0 && productForm) {
        requestButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                productForm.classList.add('product-form--highlight');
                
                const formPosition = productForm.getBoundingClientRect().top + window.pageYOffset - 100;
                
                window.scrollTo({
                    top: formPosition,
                    behavior: 'smooth'
                });
                
                setTimeout(() => {
                    productForm.classList.remove('product-form--highlight');
                }, 3000);
                
                return false;
            });
        });
    }

    // Product order form handling
    if (productForm) {
        const productButton = productForm.querySelector('.product-button');
        const nameInput = productForm.querySelector('input[placeholder="Имя"]');
        const phoneInput = productForm.querySelector('input[placeholder="Телефон"]');
        const emailInput = productForm.querySelector('input[placeholder="E-mail"]');
        const checkboxes = productForm.querySelectorAll('input[type="checkbox"]');
        
        if (phoneInput) {
            if (phoneInput.value === '') {
                phoneInput.value = '+7 ';
            }
            
            phoneInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                
                if (value.length === 0) {
                    e.target.value = '';
                    return;
                }
                
                if (value[0] === '7' || value[0] === '8') {
                    value = value.substring(1);
                }
                
                if (value.length > 10) {
                    value = value.substring(0, 10);
                }
                
                let formatted = '+7';
                if (value.length > 0) {
                    formatted += ' (' + value.substring(0, 3);
                }
                if (value.length > 3) {
                    formatted += ') ' + value.substring(3, 6);
                }
                if (value.length > 6) {
                    formatted += '-' + value.substring(6, 8);
                }
                if (value.length > 8) {
                    formatted += '-' + value.substring(8, 10);
                }
                
                e.target.value = formatted;
                validateField(e.target);
            });
            
            phoneInput.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && e.target.value === '+7 ') {
                    e.preventDefault();
                    e.target.value = '';
                }
            });
            
            phoneInput.addEventListener('focus', function(e) {
                if (e.target.value === '') {
                    e.target.value = '+7 ';
                }
            });
            
            phoneInput.addEventListener('blur', function(e) {
                validateField(e.target);
            });
        }
        
        // Name input validation
        if (nameInput) {
            nameInput.addEventListener('input', function(e) {
                validateField(e.target);
            });
            
            nameInput.addEventListener('blur', function(e) {
                validateField(e.target);
            });
        }
        
        // Email input validation
        if (emailInput) {
            emailInput.addEventListener('input', function(e) {
                validateField(e.target);
            });
            
            emailInput.addEventListener('blur', function(e) {
                validateField(e.target);
            });
        }
        
        // Form submission
        productButton.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            console.log('Form submission started');
            
            if (!validateForm()) {
                console.log('Form validation failed');
                return;
            }
            
            const productIdInput = productForm.querySelector('input[name="product_id"]');
            const formData = {
                product_id: parseInt(productIdInput ? productIdInput.value : window.location.pathname.split('/')[2] || 0),
                name: nameInput.value.trim(),
                phone: phoneInput.value.trim(),
                email: emailInput.value.trim(),
                _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            };
            
            console.log('Sending data:', formData);
            
            productButton.disabled = true;
            productButton.textContent = 'Отправка...';
            
            fetch('/order', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': formData._token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.success) {
                    console.log('Success response received, calling showSuccessModal...');
                    showSuccessModal();
                    productForm.reset();
                    // Сброс стилей полей
                    [nameInput, phoneInput, emailInput].forEach(input => {
                        if (input) {
                            input.classList.remove('valid', 'invalid');
                        }
                    });
                } else {
                    console.error('Form errors:', data.errors);
                    showErrorModal(data.errors || {});
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showErrorModal({ general: ['Произошла ошибка при отправке заявки'] });
            })
            .finally(() => {
                productButton.disabled = false;
                productButton.innerHTML = 'Оформить заказ <span class="product-button__arrow"><svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11" fill="none"><path d="M0.472589 0.9177C0.410103 0.979675 0.360507 1.05341 0.326661 1.13465C0.292816 1.21589 0.27539 1.30302 0.27539 1.39103C0.27539 1.47904 0.292816 1.56618 0.326661 1.64742C0.360507 1.72866 0.410104 1.80239 0.472589 1.86436L3.52592 4.9177C3.58841 4.97967 3.638 5.05341 3.67185 5.13465C3.7057 5.21589 3.72312 5.30302 3.72312 5.39103C3.72312 5.47904 3.7057 5.56618 3.67185 5.64742C3.638 5.72866 3.58841 5.80239 3.52592 5.86437L0.472589 8.9177C0.410104 8.97967 0.360507 9.05341 0.326662 9.13465C0.292816 9.21589 0.275391 9.30302 0.275391 9.39103C0.275391 9.47904 0.292816 9.56618 0.326662 9.64742C0.360508 9.72866 0.410104 9.80239 0.472589 9.86437C0.597498 9.98853 0.766466 10.0582 0.942589 10.0582C1.11871 10.0582 1.28768 9.98853 1.41259 9.86437L4.47259 6.80437C4.84712 6.42936 5.0575 5.92103 5.0575 5.39103C5.0575 4.86103 4.84712 4.3527 4.47259 3.9777L1.41259 0.9177C1.28768 0.793532 1.11871 0.723837 0.942589 0.723837C0.766465 0.723837 0.597497 0.793532 0.472589 0.9177Z" fill="#F0F4FF" /></svg></span>';
            });
        });
        
        function validateForm() {
            let isValid = true;
            
            // Validate name
            if (!nameInput.value.trim()) {
                nameInput.classList.add('invalid');
                isValid = false;
            } else {
                nameInput.classList.add('valid');
                nameInput.classList.remove('invalid');
            }
            
            // Validate phone - более мягкая проверка
            const phoneValue = phoneInput.value.trim();
            if (!phoneValue || phoneValue.length < 10) {
                phoneInput.classList.add('invalid');
                isValid = false;
            } else {
                phoneInput.classList.add('valid');
                phoneInput.classList.remove('invalid');
            }
            
            // Validate checkboxes
            checkboxes.forEach(checkbox => {
                if (!checkbox.checked) {
                    checkbox.classList.add('invalid');
                    isValid = false;
                } else {
                    checkbox.classList.remove('invalid');
                }
            });
            
            return isValid;
        }
        
        function validateField(field) {
            field.classList.remove('valid', 'invalid');
            
            if (field.value.trim() === '') {
                return;
            }
            
            if (field === nameInput) {
                if (field.value.trim().length > 0) {
                    field.classList.add('valid');
                } else {
                    field.classList.add('invalid');
                }
            } else if (field === phoneInput) {
                if (field.value.trim().length >= 10) {
                    field.classList.add('valid');
                } else {
                    field.classList.add('invalid');
                }
            } else if (field === emailInput) {
                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (emailPattern.test(field.value.trim())) {
                    field.classList.add('valid');
                } else {
                    field.classList.add('invalid');
                }
            }
        }
        
        function showSuccessModal() {
            console.log('showSuccessModal called');
            const modal = document.querySelector('.modal-success');
            console.log('Modal element:', modal);
            if (modal) {
                console.log('Setting modal styles...');
                // Method 1: Inline styles
                modal.style.display = 'flex';
                modal.style.opacity = '1';
                modal.style.visibility = 'visible';
                document.body.style.overflow = 'hidden';
                
                // Method 2: Add CSS class (backup)
                modal.classList.add('modal--active');
                
                console.log('Modal styles set:', {
                    display: modal.style.display,
                    opacity: modal.style.opacity,
                    visibility: modal.style.visibility,
                    classList: modal.classList.toString()
                });
            } else {
                console.error('Modal element not found!');
            }
        }
        
        function showErrorModal(errors) {
            console.error('Form errors:', errors);
            
            const fieldNames = {
                'product_id': 'Товар',
                'name': 'Имя',
                'phone': 'Телефон',
                'email': 'Электронная почта'
            };
            
            let errorMessage = 'Произошла ошибка при отправке заявки:\n\n';
            for (let field in errors) {
                if (errors[field] && errors[field].length > 0) {
                    const fieldName = fieldNames[field] || field;
                    errorMessage += `• ${fieldName}: ${errors[field].join(', ')}\n`;
                }
            }
            
            alert(errorMessage);
        }
    }

});