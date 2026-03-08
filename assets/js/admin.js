// Admin Dashboard JavaScript
$(document).ready(function() {
    // Initialize Bootstrap components
    $('[data-bs-toggle="tooltip"]').tooltip();
    $('[data-bs-toggle="popover"]').popover();
    
    // Remove preload class
    $('body').removeClass('preload');
    
    // ===== FORM HANDLING =====
    function initForms() {
        // Form submission loading states
        $('form').on('submit', function() {
            const $form = $(this);
            const $submitBtn = $form.find('button[type="submit"]');
            const originalText = $submitBtn.html();
            
            if (!$submitBtn.hasClass('no-loading')) {
                $submitBtn.prop('disabled', true)
                    .addClass('btn-loading')
                    .html('<span class="spinner-border spinner-border-sm me-2"></span>Processing...');
                
                // Re-enable after 30 seconds if something went wrong
                setTimeout(function() {
                    $submitBtn.prop('disabled', false)
                        .removeClass('btn-loading')
                        .html(originalText);
                }, 30000);
            }
        });
        
        // Image upload preview
        $('.image-upload, .icon-upload, .avatar-upload').on('change', function(e) {
            const input = this;
            const $container = $(this).closest('.image-upload-container');
            const $preview = $container.find('.image-preview, .icon-preview, .avatar-preview');
            const $placeholder = $container.find('.upload-placeholder');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    $preview.attr('src', e.target.result).show();
                    $placeholder.hide();
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        });
        
        // Click on upload container triggers file input
        $('.image-upload-container').on('click', function(e) {
            if (e.target.tagName !== 'INPUT') {
                $(this).find('input[type="file"]').click();
            }
        });
        
        // Auto-generate slugs
        $('.auto-slug').on('blur', function() {
            const $title = $(this);
            const $slug = $title.closest('.row').find('.auto-slug-target');
            
            if (!$slug.val()) {
                const title = $title.val();
                const slug = title.toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-')
                    .trim();
                $slug.val(slug);
            }
        });
        
        // Toggle password visibility
        $(document).on('click', '.toggle-password', function() {
            const $input = $(this).closest('.input-group').find('input');
            const $icon = $(this).find('i');
            
            if ($input.length && $icon.length) {
                if ($input.attr('type') === 'password') {
                    $input.attr('type', 'text');
                    $icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    $input.attr('type', 'password');
                    $icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            }
        });
    }
    
    // ===== DELETE CONFIRMATION =====
    function initDeleteConfirmations() {
        $('a[data-confirm]').on('click', function(e) {
            const message = $(this).data('confirm') || 'Are you sure you want to delete this item?';
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
        
        $('.confirm-delete').on('click', function(e) {
            if (!confirm('Are you sure? This action cannot be undone.')) {
                e.preventDefault();
                return false;
            }
        });
    }
    
    // ===== BULK ACTIONS =====
    function initBulkActions() {
        $('.bulk-select-all').on('change', function() {
            const isChecked = $(this).prop('checked');
            $('.bulk-select-item').prop('checked', isChecked);
        });
        
        $('.bulk-select-item').on('change', function() {
            const totalItems = $('.bulk-select-item').length;
            const checkedItems = $('.bulk-select-item:checked').length;
            $('.bulk-select-all').prop('checked', totalItems === checkedItems);
        });
    }
    
    // ===== NOTIFICATIONS =====
    function initNotifications() {
        // Update unread message count
        function updateUnreadCount() {
            $.ajax({
                url: BASE_URL + '/ajax/contact.php?action=get_unread_count',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (typeof response === 'object' && response.success) {
                        const count = parseInt(response.data.count);
                        const $badge = $('.nav-link[href*="contact-messages"] .badge');
                        if (count > 0) {
                            if ($badge.length) {
                                $badge.text(count).show();
                            } else {
                                $('.nav-link[href*="contact-messages"]').append(
                                    '<span class="badge bg-danger float-end">' + count + '</span>'
                                );
                            }
                        } else {
                            $badge.hide();
                        }
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Failed to fetch unread count:', error);
                }
            });
        }
        
        // Update every 30 seconds
        setInterval(updateUnreadCount, 30000);
        updateUnreadCount(); // Initial call
    }
    
    // ===== DASHBOARD ANIMATIONS =====
    function initDashboardAnimations() {
        if ($('.dashboard').length) {
            // Animate stat cards with delay
            $('.stat-card').each(function(index) {
                const $card = $(this);
                setTimeout(function() {
                    $card.addClass('fade-in');
                }, index * 100);
            });
            
            // Update active users count
            function updateActiveUsers() {
                $.ajax({
                    url: BASE_URL + '/ajax/users.php?action=get_active_count',
                    type: 'GET',
                    success: function(response) {
                        try {
                            const data = JSON.parse(response);
                            if (data.success) {
                                $('#active-users-count').text(data.count);
                            }
                        } catch(e) {}
                    }
                });
            }
            
            // Update every minute
            setInterval(updateActiveUsers, 60000);
        }
    }
    
    // ===== ALERT SYSTEM =====
    function initAlertSystem() {
        // Show alert
        window.showAlert = function(type, message, duration = 5000) {
            // Remove existing alerts
            $('.custom-alert').remove();
            
            const alertClass = type === 'success' ? 'alert-success' : 
                              type === 'error' ? 'alert-danger' : 
                              type === 'warning' ? 'alert-warning' : 'alert-info';
            
            const icon = type === 'success' ? 'fa-check-circle' :
                        type === 'error' ? 'fa-exclamation-circle' :
                        type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
            
            const alertHtml = `
                <div class="custom-alert alert ${alertClass} alert-dismissible fade show" role="alert">
                    <i class="fas ${icon} me-2"></i> ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            // Add alert to page
            $('body').append(alertHtml);
            
            // Auto remove after duration
            setTimeout(function() {
                $('.custom-alert').alert('close');
            }, duration);
        };
        
        // Auto-dismiss alerts
        $('.alert:not(.alert-permanent)').delay(5000).fadeOut(400, function() {
            $(this).remove();
        });
    }
    
    // ===== MODAL FORMS =====
    function initModalForms() {
        $('.modal-form-trigger').on('click', function() {
            const modalId = $(this).data('modal');
            const $modal = $(modalId);
            
            if ($modal.length) {
                const action = $(this).data('action');
                const id = $(this).data('id');
                
                if (action === 'edit' && id) {
                    // Load data for editing
                    loadModalData($modal, id);
                } else {
                    // Clear form for adding new
                    $modal.find('form')[0].reset();
                    $modal.find('input[name="id"]').val('');
                }
                
                // Show modal
                const modal = new bootstrap.Modal($modal[0]);
                modal.show();
            }
        });
        
        function loadModalData($modal, id) {
            const type = $modal.data('type');
            
            $.ajax({
                url: 'ajax/' + type + '.php?action=get&id=' + id,
                type: 'GET',
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            // Populate form fields
                            const $form = $modal.find('form');
                            $.each(data.data, function(key, value) {
                                const $field = $form.find('[name="' + key + '"]');
                                
                                if ($field.length) {
                                    if ($field.is(':checkbox')) {
                                        $field.prop('checked', !!value);
                                    } else if ($field.is(':radio')) {
                                        $field.filter('[value="' + value + '"]').prop('checked', true);
                                    } else {
                                        $field.val(value);
                                    }
                                }
                            });
                        }
                    } catch(e) {
                        console.error('Error loading data:', e);
                    }
                }
            });
        }
        
        // Handle modal form submission
        $('.modal-form').on('submit', function(e) {
            e.preventDefault();
            const $form = $(this);
            const $modal = $form.closest('.modal');
            const type = $modal.data('type');
            
            const formData = new FormData(this);
            formData.append('action', 'save');
            
            $.ajax({
                url: 'ajax/' + type + '.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        
                        if (data.success) {
                            showAlert('success', data.message || 'Saved successfully!');
                            
                            // Close modal
                            const modal = bootstrap.Modal.getInstance($modal[0]);
                            modal.hide();
                            
                            // Reload page or update table
                            setTimeout(function() {
                                location.reload();
                            }, 1000);
                        } else {
                            showAlert('error', data.message || 'Error saving data.');
                        }
                    } catch(e) {
                        showAlert('error', 'Error processing response.');
                    }
                },
                error: function() {
                    showAlert('error', 'Network error. Please try again.');
                }
            });
        });
    }
    
    // ===== SLUG GENERATION =====
    function initSlugGeneration() {
        // Generate slug on title change
        $('#title').on('input', function() {
            var title = $(this).val();
            var slugField = $('#slug');
            
            // Only auto-generate if slug hasn't been manually edited
            if (!slugField.data('manual')) {
                slugField.val(generateSlug(title));
            }
        });
        
        // Mark slug as manually edited
        $('#slug').on('input', function() {
            $(this).data('manual', 'true');
        });
        
        // Auto-generate slug on blur
        $('#title').on('blur', function() {
            if (!$('#slug').val()) {
                $('#slug').val(generateSlug($(this).val()));
            }
        });
    }
    
    function generateSlug(text) {
        return text.toLowerCase().trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    }
    
    // ===== ICON TYPE TOGGLE =====
    function initIconTypeToggle() {
        // Icon type toggle
        function toggleIconFields() {
            var iconType = $('input[name="icon_type"]:checked').val();
            if (iconType === 'image') {
                $('#icon_class_container').hide();
                $('#icon_image_container').show();
                $('#icon').prop('required', false);
            } else {
                $('#icon_class_container').show();
                $('#icon_image_container').hide();
                $('#icon').prop('required', true);
            }
        }
        
        $('input[name="icon_type"]').on('change', toggleIconFields);
        toggleIconFields();
    }
    
    // ===== SEO COUNTERS =====
    function initSEOCounters() {
        // SEO title character counter (for services/portfolio)
        $('#seo_title').on('input', function() {
            var length = $(this).val().length;
            $('#seo_title_count').text(length + '/60 characters');
            
            if (length > 60) {
                $('#seo_title_count').removeClass('text-primary').addClass('text-danger');
            } else {
                $('#seo_title_count').removeClass('text-danger').addClass('text-primary');
            }
            
            // Update preview
            var title = $(this).val() || $('#title').val();
            $('#preview_title').text(title + ' | Rajoriya Business Solutions');
        });
        
        // SEO description character counter (for services/portfolio)
        $('#seo_description').on('input', function() {
            var length = $(this).val().length;
            $('#seo_desc_count').text(length + '/160 characters');
            
            if (length > 160) {
                $('#seo_desc_count').removeClass('text-primary').addClass('text-danger');
            } else {
                $('#seo_desc_count').removeClass('text-danger').addClass('text-primary');
            }
            
            // Update preview
            $('#preview_description').text($(this).val() || $('#description').val());
        });
        
        // Meta title character counter (for blogs)
        $('#meta_title').on('input', function() {
            var length = $(this).val().length;
            $('#meta_title_count').text(length + '/60 characters');
            
            if (length > 60) {
                $('#meta_title_count').removeClass('text-primary').addClass('text-danger');
            } else {
                $('#meta_title_count').removeClass('text-danger').addClass('text-primary');
            }
        });
        
        // Meta description character counter (for blogs)
        $('#meta_description').on('input', function() {
            var length = $(this).val().length;
            $('#meta_desc_count').text(length + '/160 characters');
            
            if (length > 160) {
                $('#meta_desc_count').removeClass('text-primary').addClass('text-danger');
            } else {
                $('#meta_desc_count').removeClass('text-danger').addClass('text-primary');
            }
        });
        
        // Update preview when title or slug changes
        $('#title').on('input', function() {
            if (!$('#seo_title').val()) {
                $('#preview_title').text($(this).val() + ' | Rajoriya Business Solutions');
            }
        });
        
        $('#slug').on('input', function() {
            var baseUrl = BASE_URL || '';
            $('#preview_url').text(baseUrl + '/services/' + $(this).val());
        });
        
        // Auto-generate slug and update preview URL
        $('#title').on('blur', function() {
            if (!$('#slug').val()) {
                var slug = generateSlug($(this).val());
                $('#slug').val(slug);
                var baseUrl = BASE_URL || '';
                $('#preview_url').text(baseUrl + '/services/' + slug);
            }
        });
        
        // Initialize counters
        $('#seo_title').trigger('input');
        $('#seo_description').trigger('input');
        $('#meta_title').trigger('input');
        $('#meta_description').trigger('input');
    }
    
    // ===== INITIALIZE ALL FUNCTIONS =====
    initForms();
    initDeleteConfirmations();
    initBulkActions();
    initNotifications();
    initDashboardAnimations();
    initAlertSystem();
    initModalForms();
    // initSidebarToggle() removed - sidebar toggle is handled by footer.php JavaScript
    
    // Initialize page-specific functionality
    initSlugGeneration();
    initIconTypeToggle();
    initSEOCounters();
    
    // ===== UTILITY FUNCTIONS =====
    
    // Toggle visibility of elements
    $('.toggle-target').on('click', function(e) {
        e.preventDefault();
        const target = $(this).data('target');
        $(target).toggle();
    });
    
    // Auto-refresh data tables
    if ($('.data-table').length) {
        setInterval(function() {
            if ($('.auto-refresh-checkbox').prop('checked')) {
                window.location.reload();
            }
        }, 60000); // Refresh every minute if auto-refresh is enabled
    }
    
    // Handle file size validation
    $('input[type="file"][data-max-size]').on('change', function() {
        const maxSize = $(this).data('max-size') * 1024 * 1024; // Convert MB to bytes
        const file = this.files[0];
        
        if (file && file.size > maxSize) {
            alert('File size exceeds ' + $(this).data('max-size') + 'MB limit.');
            $(this).val('');
        }
    });
    
    // Handle character counters
    $('.char-counter').each(function() {
        const $input = $(this);
        const $counter = $input.siblings('.char-count');
        const maxLength = $input.attr('maxlength');
        
        if ($counter.length && maxLength) {
            $input.on('input', function() {
                const length = $input.val().length;
                $counter.text(length + '/' + maxLength);
                
                if (length > maxLength * 0.9) {
                    $counter.addClass('text-danger');
                } else {
                    $counter.removeClass('text-danger');
                }
            });
            
            // Trigger initial count
            $input.trigger('input');
        }
    });
    
    console.log('Admin dashboard initialized successfully.');
    
    // ===== TABLE SORTING FUNCTIONALITY =====
    function initTableSorting() {
        // Make all admin tables sortable
        $('.table thead th').css('cursor', 'pointer');
        
        $('.table thead th').on('click', function() {
            var $table = $(this).closest('table');
            var $tbody = $table.find('tbody');
            var $th = $(this);
            var columnIndex = $th.index();
            var columnType = $th.data('sort') || 'text';
            var currentSort = $th.data('sort-dir') || 'asc';
            var newSort = currentSort === 'asc' ? 'desc' : 'asc';
            
            // Remove sort indicators from all columns
            $table.find('thead th').each(function() {
                $(this).removeData('sort-dir');
                var icon = $(this).find('i.sort-icon');
                if (icon.length) {
                    icon.removeClass('fa-sort-up fa-sort-down').addClass('fa-sort');
                }
            });
            
            // Add sort indicator to clicked column
            $th.data('sort-dir', newSort);
            var sortIcon = $th.find('i.sort-icon');
            if (sortIcon.length) {
                sortIcon.removeClass('fa-sort');
                sortIcon.addClass(newSort === 'asc' ? 'fa-sort-up' : 'fa-sort-down');
            }
            
            // Sort the rows
            var rows = $tbody.find('tr').get();
            
            rows.sort(function(a, b) {
                var aVal = $(a).find('td').eq(columnIndex).text().trim();
                var bVal = $(b).find('td').eq(columnIndex).text().trim();
                
                // Handle different data types
                if (columnType === 'number') {
                    aVal = parseFloat(aVal.replace(/[^0-9.-]/g, '')) || 0;
                    bVal = parseFloat(bVal.replace(/[^0-9.-]/g, '')) || 0;
                    return newSort === 'asc' ? aVal - bVal : bVal - aVal;
                } else if (columnType === 'date') {
                    aVal = new Date(aVal);
                    bVal = new Date(bVal);
                    return newSort === 'asc' ? aVal - bVal : bVal - aVal;
                } else {
                    // Text sort (case-insensitive)
                    aVal = aVal.toLowerCase();
                    bVal = bVal.toLowerCase();
                    if (newSort === 'asc') {
                        return aVal.localeCompare(bVal);
                    } else {
                        return bVal.localeCompare(aVal);
                    }
                }
            });
            
            // Re-append sorted rows
            $.each(rows, function(idx, row) {
                $tbody.append(row);
            });
        });
    }
    
    // Initialize table sorting
    initTableSorting();
    
    // Add sort icons to table headers (except action columns)
    $('.table thead th').not(':last-child').each(function() {
        var $th = $(this);
        if (!$th.find('i.sort-icon').length) {
            $th.append(' <i class="fas fa-sort sort-icon ms-1"></i>');
        }
    });
});