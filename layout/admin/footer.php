            </main>
        </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- Admin JS -->
    <script src="<?php echo BASE_URL; ?>/assets/js/admin.js?v=<?php echo time(); ?>"></script>
    
    <!-- CKEditor 5 Configuration -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize CKEditor for all textareas with class 'editor'
        const editorTextareas = document.querySelectorAll('textarea.editor');
        
        if (typeof ClassicEditor !== 'undefined' && editorTextareas.length > 0) {
            editorTextareas.forEach(function(textarea) {
                ClassicEditor.create(textarea, {
                    language: 'en',
                    toolbar: [
                        'heading',
                        '|',
                        'bold',
                        'italic',
                        'underline',
                        'strikethrough',
                        '|',
                        'fontColor',
                        'fontSize',
                        'highlight',
                        '|',
                        'alignment',
                        '|',
                        'bulletedList',
                        'numberedList',
                        '|',
                        'outdent',
                        'indent',
                        '|',
                        'link',
                        'imageUpload',
                        'blockQuote',
                        'insertTable',
                        'mediaEmbed',
                        '|',
                        'undo',
                        'redo'
                    ],
                    heading: {
                        options: [
                            { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                            { model: 'heading1', view: 'h1', title: 'Heading 1', class: 'ck-heading_h1' },
                            { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_h2' },
                            { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_h3' }
                        ]
                    },
                    fontColor: {
                        colors: [
                            { color: 'hsl(0, 0%, 0%)', label: 'Black' },
                            { color: 'hsl(0, 0%, 30%)', label: 'Dark Grey' },
                            { color: 'hsl(0, 0%, 60%)', label: 'Grey' },
                            { color: 'hsl(0, 75%, 60%)', label: 'Red' },
                            { color: 'hsl(30, 75%, 60%)', label: 'Orange' },
                            { color: 'hsl(150, 75%, 50%)', label: 'Green' },
                            { color: 'hsl(200, 75%, 60%)', label: 'Blue' }
                        ]
                    },
                    link: {
                        addTargetToExternalLinks: true,
                        defaultProtocol: 'https://'
                    },
                    image: {
                        toolbar: [
                            'imageTextAlternative',
                            '|',
                            'imageStyle:inline',
                            'imageStyle:block',
                            'imageStyle:side'
                        ],
                        upload: {
                            types: ['jpeg', 'jpg', 'png', 'gif', 'webp'],
                            maxFileSize: 10000000
                        }
                    },
                    table: {
                        contentToolbar: [
                            'tableColumn',
                            'tableRow',
                            'mergeTableCells'
                        ]
                    },
                    mediaEmbed: {
                        previewsInData: true
                    },
                    placeholder: 'Enter your content here...'
                }).then(function(editor) {
                    console.log('CKEditor initialized for:', textarea.id);
                }).catch(function(error) {
                    console.error('CKEditor initialization error:', error);
                });
            });
        } else {
            console.warn('CKEditor not loaded or no editor textareas found');
        }
    });
    </script>
    
    <!-- Sidebar JavaScript -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        'use strict';
        
        var sidebar = document.getElementById('admin-sidebar');
        var overlay = document.getElementById('sidebar-overlay');
        var mainContent = document.querySelector('.main-content-area');
        var toggleBtn = document.getElementById('sidebar-toggle');
        var closeBtn = document.getElementById('sidebar-close');
        
        function isMobile() {
            return window.innerWidth < 992;
        }
        
        function showSidebar() {
            sidebar.classList.add('show');
            if (overlay) overlay.classList.add('show');
        }
        
        function hideSidebar() {
            sidebar.classList.remove('show');
            if (overlay) overlay.classList.remove('show');
        }
        
        function toggleSidebar(e) {
            if (e && e.preventDefault) e.preventDefault();
            
            if (sidebar.classList.contains('show')) {
                hideSidebar();
            } else {
                showSidebar();
            }
        }
        
        // Toggle button click
        if (toggleBtn) {
            toggleBtn.addEventListener('click', toggleSidebar);
        }
        
        // Close button click
        if (closeBtn) {
            closeBtn.addEventListener('click', hideSidebar);
        }
        
        // Overlay click to close
        if (overlay) {
            overlay.addEventListener('click', hideSidebar);
        }
        
        // Escape key to close
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideSidebar();
            }
        });
        
        // Close sidebar when clicking menu links on mobile
        var menuLinks = document.querySelectorAll('.sidebar-menu .menu-link');
        menuLinks.forEach(function(link) {
            link.addEventListener('click', function() {
                if (isMobile()) {
                    hideSidebar();
                }
            });
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (!isMobile()) {
                // On desktop, always show sidebar
                sidebar.classList.add('show');
                if (overlay) overlay.classList.remove('show');
            }
        });
        
        // Initial state
        if (!isMobile()) {
            sidebar.classList.add('show');
        }
    });
    </script>
</body>
</html>
