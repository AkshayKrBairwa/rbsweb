<?php
// Careers Page - Dynamic Version with Database
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../modules/careers.php';

// Fetch jobs from database
$jobs = getAllVacancies(true);

// Check if we're viewing a specific vacancy
$vacancy_slug = $_GET['slug'] ?? '';
$vacancy = null;
if ($vacancy_slug) {
    $vacancy = getVacancyBySlug($vacancy_slug);
}
?>

<!-- Careers Hero -->
<section class="home-hero position-relative overflow-hidden px-4" id="careers" style="background: linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%); padding: clamp(70px, 8vh, 100px) 0 clamp(40px, 6vh, 60px) 0;">
    <?php if ($vacancy): ?>
    <!-- Single Vacancy View -->
    <svg width="400" height="400" viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;top:-80px;left:-80px;z-index:0;opacity:0.12;">
        <circle cx="200" cy="200" r="200" fill="#f71735"/>
    </svg>
    <svg width="300" height="300" viewBox="0 0 300 300" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;bottom:-100px;right:-100px;z-index:0;opacity:0.10;">
        <circle cx="150" cy="150" r="150" fill="#f71735"/>
    </svg>
    <div class="container position-relative  mt-2" style="z-index:1;">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="d-flex align-items-center justify-content-center mb-3">
                    <span style="display:inline-block;width:36px;height:6px;background:linear-gradient(90deg,#f71735 0,#d6142f 100%);border-radius:3px;margin-right:12px;"></span>
                    <span class="text-uppercase fw-semibold" style="color:#f71735;letter-spacing:2px;opacity:0.85;font-size:0.85rem;">Job Details</span>
                </div>
                <h2 class="fw-bold mb-3"><?php echo htmlspecialchars($vacancy['title']); ?></h2>
                <p class="lead mb-4">
                    <?php echo htmlspecialchars($vacancy['department'] ?? ''); ?> 
                    • <?php echo htmlspecialchars($vacancy['location'] ?? ''); ?>
                    • <?php echo htmlspecialchars($vacancy['employment_type'] ?? ''); ?>
                </p>
                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <a href="#job-details" class="btn btn-primary btn-md px-4" style="background:#f71735;border-color:#f71735;font-weight:600;">
                        <i class="fas fa-info-circle me-2"></i>View Details
                    </a>
                    <button class="btn btn-primary btn-md px-4" data-bs-toggle="modal" data-bs-target="#applyModal" data-vacancy-id="<?php echo $vacancy['id']; ?>" data-vacancy-title="<?php echo htmlspecialchars($vacancy['title']); ?>" style="background:#f71735;border-color:#f71735;font-weight:600;">
                        <i class="fas fa-paper-plane me-2"></i>Apply Now
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- All Vacancies View -->
    <svg width="400" height="400" viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;top:-80px;left:-80px;z-index:0;opacity:0.12;">
        <circle cx="200" cy="200" r="200" fill="#f71735"/>
    </svg>
    <svg width="300" height="300" viewBox="0 0 300 300" fill="none" xmlns="http://www.w3.org/2000/svg" style="position:absolute;bottom:-100px;right:-100px;z-index:0;opacity:0.10;">
        <circle cx="150" cy="150" r="150" fill="#f71735"/>
    </svg>
    <div class="container position-relative  mt-2" style="z-index:1;">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="d-flex align-items-center justify-content-center mb-3">
                    <span style="display:inline-block;width:36px;height:6px;background:linear-gradient(90deg,#f71735 0,#d6142f 100%);border-radius:3px;margin-right:12px;"></span>
                    <span class="text-uppercase fw-semibold" style="color:#f71735;letter-spacing:2px;opacity:0.85;font-size:0.85rem;">Careers</span>
                </div>
                <h2 class="fw-bold mb-3" >Join Our Team</h2>
                <p class="lead mb-4" >
                    Build your career with Rajoriya Business Solutions and work on exciting e-commerce projects.
                </p>
                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <a href="#open-positions" class="btn btn-primary btn-md px-4" style="background:#f71735;border-color:#f71735;font-weight:600;">
                        <i class="fas fa-briefcase me-2"></i>View Open Positions
                    </a>
                    <a href="#why-join" class="btn btn-primary btn-md px-4" style="background:#f71735;border-color:#f71735;font-weight:600;">
                        <i class="fas fa-info-circle "></i> <span >Why Join Us</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</section>

<?php if ($vacancy): ?>
<!-- Single Job Details -->
<section class="section-padding" id="job-details" style="background:#fff;">
    <div class="container px-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
                            <div>
                                <h3 class="mb-2"><?php echo htmlspecialchars($vacancy['title']); ?></h3>
                                <div class="d-flex gap-3 text-muted flex-wrap">
                                    <span><i class="fas fa-building me-1"></i><?php echo htmlspecialchars($vacancy['department'] ?? 'General'); ?></span>
                                    <span><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($vacancy['location'] ?? 'Remote'); ?></span>
                                    <span><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($vacancy['employment_type']); ?></span>
                                    <?php if ($vacancy['salary_range']): ?>
                                    <span><i class="fas fa-money-bill-wave me-1"></i><?php echo htmlspecialchars($vacancy['salary_range']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#applyModal" data-vacancy-id="<?php echo $vacancy['id']; ?>" data-vacancy-title="<?php echo htmlspecialchars($vacancy['title']); ?>" style="background:#f71735;border-color:#f71735;">
                                <i class="fas fa-paper-plane me-2"></i>Apply Now
                            </button>
                        </div>
                        
                        <?php if ($vacancy['description']): ?>
                        <div class="mb-4">
                            <h5>Job Description</h5>
                            <div class="text-muted"><?php echo $vacancy['description']; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($vacancy['requirements']): ?>
                        <div class="mb-4">
                            <h5>Requirements</h5>
                            <div class="text-muted"><?php echo $vacancy['requirements']; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($vacancy['responsibilities']): ?>
                        <div class="mb-4">
                            <h5>Responsibilities</h5>
                            <div class="text-muted"><?php echo $vacancy['responsibilities']; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($vacancy['benefits']): ?>
                        <div class="mb-4">
                            <h5>Benefits</h5>
                            <div class="text-muted"><?php echo $vacancy['benefits']; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($vacancy['how_to_apply']): ?>
                        <div class="alert alert-info">
                            <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>How to Apply</h6>
                            <div class="mb-0"><?php echo $vacancy['how_to_apply']; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="text-center mt-4 pt-4 border-top">
                            <a href="<?php echo BASE_URL; ?>/careers" class="btn btn-outline-secondary me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to All Jobs
                            </a>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#applyModal" data-vacancy-id="<?php echo $vacancy['id']; ?>" data-vacancy-title="<?php echo htmlspecialchars($vacancy['title']); ?>" style="background:#f71735;border-color:#f71735;">
                                <i class="fas fa-paper-plane me-2"></i>Apply for this Position
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php else: ?>
<!-- Careers Content -->
<section class="section-padding careers-section" id="why-join" style="background:#fff;">
    <div class="container px-4">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="section-title">
                    <h2>Why Join Us?</h2>
                    <p class="lead">Benefits of working with Rajoriya Business Solutions</p>
                </div>
                
                <div class="careers-content">
                    <div class="row g-4 mb-5">
                        <div class="col-md-6">
                            <div class="feature-card h-100">
                                <div class="feature-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <h4>Talented Team</h4>
                                <p>Work with skilled e-commerce professionals and learn from industry experts.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="feature-card h-100">
                                <div class="feature-icon">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <h4>Competitive Salary</h4>
                                <p>Enjoy attractive compensation packages and performance-based bonuses.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="feature-card h-100">
                                <div class="feature-icon">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <h4>Growth Opportunities</h4>
                                <p>Continuous learning and development programs for career growth.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="feature-card h-100">
                                <div class="feature-icon">
                                    <i class="fas fa-balance-scale"></i>
                                </div>
                                <h4>Flexible Work</h4>
                                <p>Flexible work arrangements to maintain work-life balance.</p>
                            </div>
                        </div>
                    </div>

                    <div id="open-positions" class="mb-5">
                        <div class="section-title">
                            <h2>Open Positions</h2>
                            <p class="lead">Current job openings at Rajoriya Business Solutions</p>
                        </div>
                        
                        <?php if (!empty($jobs)): ?>
                            <div class="row g-4">
                                <?php foreach ($jobs as $job): ?>
                                    <div class="col-md-6">
                                        <div class="card h-100 shadow-sm border-0">
                                            <div class="card-body p-4">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h5 class="card-title fw-bold mb-0" style="color:var(--secondary-color);"><?php echo htmlspecialchars($job['title']); ?></h5>
                                                    <?php if ($job['salary_range']): ?>
                                                    <span class="badge bg-success"><?php echo htmlspecialchars($job['salary_range']); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="mb-3">
                                                    <span class="badge bg-light text-dark me-2 mb-1">
                                                        <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($job['location'] ?? 'Remote'); ?>
                                                    </span>
                                                    <span class="badge bg-light text-dark mb-1">
                                                        <i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($job['employment_type']); ?>
                                                    </span>
                                                </div>
                                                <?php if ($job['description']): ?>
                                                <p class="card-text mb-3" style="color:var(--gray-medium);">
                                                    <?php echo strip_tags(substr($job['description'], 0, 150)) . (strlen($job['description']) > 150 ? '...' : ''); ?>
                                                </p>
                                                <?php endif; ?>
                                                <a href="<?php echo BASE_URL; ?>/careers?slug=<?php echo $job['slug']; ?>" class="btn btn-outline-primary w-100 mb-2">
                                                    <i class="fas fa-eye me-2"></i>View Details
                                                </a>
                                                <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#applyModal" data-vacancy-id="<?php echo $job['id']; ?>" data-vacancy-title="<?php echo htmlspecialchars($job['title']); ?>" style="background:#f71735;border-color:#f71735;">
                                                    <i class="fas fa-paper-plane me-2"></i>Apply Now
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-briefcase mb-3" style="font-size:3rem;color:var(--gray-light);"></i>
                                <p class="text-muted mb-3">Currently, we don't have any open positions.</p>
                                <p>Please check back soon or send your resume to:</p>
                                <a href="mailto:info@rajoriya.in" class="btn btn-outline-primary">
                                    <i class="fas fa-envelope me-2"></i>info@rajoriya.in
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="text-center py-4 px-4 rounded-4" style="background:linear-gradient(135deg, #f8fafc 0%, #e3f0ff 100%);">
                        <h3 class="mb-3" style="color:var(--secondary-color);">Didn't find the right position?</h3>
                        <p class="mb-4" style="color:var(--gray-medium);">We're always looking for talented individuals. Send us your resume and we'll keep you in mind for future opportunities.</p>
                        <div class="d-flex flex-wrap gap-3 justify-content-center">
                            <a href="mailto:info@rajoriya.in" class="btn btn-primary btn-md px-4" style="background:#f71735;border-color:#f71735;">
                                <i class="fas fa-envelope me-2"></i>Email Us
                            </a>
                            <a href="tel:+919983404072" class="btn btn-outline-primary btn-md px-4">
                                <i class="fas fa-phone me-2"></i>Call Us
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Apply Modal -->
<div class="modal fade" id="applyModal" tabindex="-1" aria-labelledby="applyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:#f71735;border-color:#f71735;">
                <h5 class="modal-title text-white" id="applyModalLabel">Apply for <span id="modal-vacancy-title"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="applicationForm" enctype="multipart/form-data">
                    <input type="hidden" name="vacancy_id" id="vacancy_id" value="">
                    <input type="hidden" name="action" value="submit_application">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="resume" class="form-label">Resume/CV *</label>
                            <input type="file" class="form-control" id="resume" name="resume" accept=".pdf,.doc,.docx" required>
                            <small class="text-muted">Accepted formats: PDF, DOC, DOCX (Max 5MB)</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="linkedin_url" class="form-label">LinkedIn Profile</label>
                        <input type="url" class="form-control" id="linkedin_url" name="linkedin_url" placeholder="https://linkedin.com/in/yourprofile">
                    </div>
                    
                    <div class="mb-3">
                        <label for="portfolio_url" class="form-label">Portfolio/Website</label>
                        <input type="url" class="form-control" id="portfolio_url" name="portfolio_url" placeholder="https://yourportfolio.com">
                    </div>
                    
                    <div class="mb-3">
                        <label for="cover_letter" class="form-label">Cover Letter</label>
                        <textarea class="form-control" id="cover_letter" name="cover_letter" rows="5" placeholder="Tell us why you're a great fit for this role..."></textarea>
                    </div>
                    
                    <div id="application-message"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="submit-application" style="background:#f71735;border-color:#f71735;">
                    <i class="fas fa-paper-plane me-2"></i>Submit Application
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle modal vacancy title
    const applyModal = document.getElementById('applyModal');
    if (applyModal) {
        applyModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const vacancyId = button.getAttribute('data-vacancy-id');
            const vacancyTitle = button.getAttribute('data-vacancy-title');
            
            document.getElementById('modal-vacancy-title').textContent = vacancyTitle;
            document.getElementById('vacancy_id').value = vacancyId;
            
            // Clear previous messages
            document.getElementById('application-message').innerHTML = '';
        });
        
        applyModal.addEventListener('hidden.bs.modal', function() {
            document.getElementById('applicationForm').reset();
            document.getElementById('application-message').innerHTML = '';
        });
    }
    
    // Handle application submission
    const submitBtn = document.getElementById('submit-application');
    if (submitBtn) {
        submitBtn.addEventListener('click', function() {
            const form = document.getElementById('applicationForm');
            const formData = new FormData(form);
            const messageDiv = document.getElementById('application-message');
            
            // Basic validation
            const fullName = document.getElementById('full_name').value.trim();
            const email = document.getElementById('email').value.trim();
            const resume = document.getElementById('resume').value;
            
            if (!fullName || !email || !resume) {
                messageDiv.innerHTML = '<div class="alert alert-danger">Please fill in all required fields.</div>';
                return;
            }
            
            // Disable button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
            
            fetch('<?php echo BASE_URL; ?>/ajax/careers.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageDiv.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    form.reset();
                    setTimeout(function() {
                        const modal = bootstrap.Modal.getInstance(applyModal);
                        modal.hide();
                    }, 3000);
                } else {
                    messageDiv.innerHTML = '<div class="alert alert-danger">' + data.message + '</div>';
                }
            })
            .catch(error => {
                messageDiv.innerHTML = '<div class="alert alert-danger">An error occurred. Please try again.</div>';
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Submit Application';
            });
        });
    }
});
</script>
