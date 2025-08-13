/**
 * Client-Side Validation for Job Application Form
 * Reference: HTML5 Constraint Validation API - https://developer.mozilla.org/en-US/docs/Web/API/Constraint_validation
 * Bootstrap Form Validation - https://getbootstrap.com/docs/5.3/forms/validation/
 */

// Application state management
const ApplicationForm = {
    form: null,
    submitBtn: null,
    isSubmitting: false,
    
    // Initialize the application
    init() {
        this.form = document.getElementById('jobApplicationForm');
        this.submitBtn = document.getElementById('submitBtn');
        this.setupEventListeners();
        this.setupRealTimeValidation();
        console.log('Job Application Form initialized successfully');
    },
    
    // Setup all event listeners
    setupEventListeners() {
        // Form submission handler
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
        
        // Real-time validation for all form controls
        const formControls = this.form.querySelectorAll('.form-control, .form-select, .form-check-input');
        formControls.forEach(control => {
            control.addEventListener('blur', (e) => this.validateField(e.target));
            control.addEventListener('input', (e) => this.clearFieldError(e.target));
        });
        
        // File upload specific validation
        const fileInput = document.getElementById('cvUpload');
        fileInput.addEventListener('change', (e) => this.validateFile(e.target));
        
        // Cover letter character count
        const coverLetterTextarea = document.getElementById('coverLetter');
        coverLetterTextarea.addEventListener('input', (e) => this.updateCharacterCount(e.target));
        
        // Phone number formatting
        const phoneInput = document.getElementById('phone');
        phoneInput.addEventListener('input', (e) => this.formatPhoneNumber(e.target));
    },
    
    // Setup real-time validation
    setupRealTimeValidation() {
        // Email validation with debouncing
        const emailInput = document.getElementById('email');
        let emailTimeout;
        emailInput.addEventListener('input', (e) => {
            clearTimeout(emailTimeout);
            emailTimeout = setTimeout(() => {
                this.validateEmail(e.target);
            }, 500);
        });
        
        // Name validation (no numbers)
        const nameInput = document.getElementById('fullName');
        nameInput.addEventListener('input', (e) => {
            this.validateName(e.target);
        });
    },
    
    // Handle form submission
    async handleSubmit(e) {
        e.preventDefault();
        
        // Prevent double submission
        if (this.isSubmitting) return;
        
        // Validate entire form
        if (!this.validateForm()) {
            this.showAlert('Please correct the errors below and try again.', 'danger');
            return;
        }
        
        // Show loading state
        this.setLoadingState(true);
        
        try {
            // Create FormData object
            const formData = new FormData(this.form);
            
            // Submit form via AJAX
            const response = await fetch('process_application.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showAlert(result.message, 'success');
                this.resetForm();
            } else {
                this.showAlert(result.message, 'danger');
            }
            
        } catch (error) {
            console.error('Submission error:', error);
            this.showAlert('An error occurred while submitting your application. Please try again.', 'danger');
        } finally {
            this.setLoadingState(false);
        }
    },
    
    // Validate entire form
    validateForm() {
        let isValid = true;
        const formControls = this.form.querySelectorAll('.form-control, .form-select, .form-check-input');
        
        formControls.forEach(control => {
            if (!this.validateField(control)) {
                isValid = false;
            }
        });
        
        return isValid;
    },
    
    // Validate individual field
    validateField(field) {
        const value = field.value.trim();
        const fieldName = field.name;
        let isValid = true;
        let errorMessage = '';
        
        // Required field validation
        if (field.hasAttribute('required') && !value) {
            isValid = false;
            errorMessage = `${this.getFieldLabel(field)} is required.`;
        }
        
        // Field-specific validation
        switch (fieldName) {
            case 'full_name':
                if (value && !this.isValidName(value)) {
                    isValid = false;
                    errorMessage = 'Name should only contain letters and spaces.';
                }
                break;
                
            case 'email':
                if (value && !this.isValidEmail(value)) {
                    isValid = false;
                    errorMessage = 'Please enter a valid email address.';
                }
                break;
                
            case 'phone':
                if (value && !this.isValidPhone(value)) {
                    isValid = false;
                    errorMessage = 'Please enter a valid phone number.';
                }
                break;
                
            case 'cover_letter':
                if (value && value.length > 1000) {
                    isValid = false;
                    errorMessage = 'Cover letter must be less than 1000 characters.';
                }
                break;
        }
        
        // Update field appearance
        this.updateFieldValidation(field, isValid, errorMessage);
        return isValid;
    },
    
    // Validate file upload
    validateFile(fileInput) {
        const file = fileInput.files[0];
        let isValid = true;
        let errorMessage = '';
        
        if (file) {
            // Check file size (5MB limit)
            if (file.size > 5 * 1024 * 1024) {
                isValid = false;
                errorMessage = 'File size must be less than 5MB.';
            }
            
            // Check file type
            const allowedTypes = ['application/pdf', 'application/msword', 
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            if (!allowedTypes.includes(file.type)) {
                isValid = false;
                errorMessage = 'Only PDF, DOC, and DOCX files are allowed.';
            }
        } else if (fileInput.hasAttribute('required')) {
            isValid = false;
            errorMessage = 'Please select a CV file to upload.';
        }
        
        this.updateFieldValidation(fileInput, isValid, errorMessage);
        return isValid;
    },
    
    // Update field validation appearance
    updateFieldValidation(field, isValid, errorMessage) {
        field.classList.remove('is-valid', 'is-invalid');
        
        const feedback = field.parentNode.querySelector('.invalid-feedback');
        
        if (isValid) {
            field.classList.add('is-valid');
            if (feedback) feedback.textContent = '';
        } else {
            field.classList.add('is-invalid');
            if (feedback) feedback.textContent = errorMessage;
        }
    },
    
    // Clear field error on input
    clearFieldError(field) {
        field.classList.remove('is-invalid');
        const feedback = field.parentNode.querySelector('.invalid-feedback');
        if (feedback) feedback.textContent = '';
    },
    
    // Validation helper functions
    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    },
    
    isValidName(name) {
        const nameRegex = /^[a-zA-Z\s'.-]+$/;
        return nameRegex.test(name) && name.length >= 2;
    },
    
    isValidPhone(phone) {
        const phoneRegex = /^[\+]?[\d\s\-\(\)]{10,15}$/;
        return phoneRegex.test(phone.replace(/\s/g, ''));
    },
    
    // Format phone number as user types
    formatPhoneNumber(phoneInput) {
        let value = phoneInput.value.replace(/\D/g, '');
        
        if (value.length >= 6) {
            value = value.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
        } else if (value.length >= 3) {
            value = value.replace(/(\d{3})(\d{3})/, '($1) $2');
        }
        
        phoneInput.value = value;
    },
    
    // Update character count for cover letter
    updateCharacterCount(textarea) {
        const maxLength = 1000;
        const currentLength = textarea.value.length;
        const remaining = maxLength - currentLength;
        
        let countElement = textarea.parentNode.querySelector('.char-count');
        if (!countElement) {
            countElement = document.createElement('div');
            countElement.className = 'char-count form-text';
            textarea.parentNode.appendChild(countElement);
        }
        
        countElement.textContent = `${remaining} characters remaining`;
        countElement.className = `char-count form-text ${remaining < 0 ? 'text-danger' : 'text-muted'}`;
    },
    
    // Validate email field specifically
    validateEmail(emailInput) {
        const email = emailInput.value.trim();
        if (email && this.isValidEmail(email)) {
            // Additional check: Common email providers
            const commonProviders = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com'];
            const domain = email.split('@')[1];
            
            if (commonProviders.includes(domain)) {
                emailInput.classList.add('is-valid');
            }
        }
    },
    
    // Validate name field specifically
    validateName(nameInput) {
        const name = nameInput.value.trim();
        
        // Remove any numbers as user types
        nameInput.value = name.replace(/[0-9]/g, '');
        
        if (name && this.isValidName(name)) {
            nameInput.classList.add('is-valid');
        }
    },
    
    // Get field label for error messages
    getFieldLabel(field) {
        const label = field.parentNode.querySelector('label');
        return label ? label.textContent.replace(' *', '') : field.name;
    },
    
    // Show alert messages
    showAlert(message, type) {
        const alertContainer = document.getElementById('alertContainer');
        const alertId = 'alert-' + Date.now();
        
        const alertHTML = `
            <div class="alert alert-${type} alert-dismissible fade show slide-up" role="alert" id="${alertId}">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        alertContainer.innerHTML = alertHTML;
        
        // Auto-dismiss success alerts after 5 seconds
        if (type === 'success') {
            setTimeout(() => {
                const alertElement = document.getElementById(alertId);
                if (alertElement) {
                    const bsAlert = new bootstrap.Alert(alertElement);
                    bsAlert.close();
                }
            }, 5000);
        }
        
        // Scroll to alert
        alertContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    },
    
    // Set loading state for submit button
    setLoadingState(loading) {
        this.isSubmitting = loading;
        
        if (loading) {
            this.submitBtn.classList.add('btn-loading');
            this.submitBtn.disabled = true;
            this.submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
        } else {
            this.submitBtn.classList.remove('btn-loading');
            this.submitBtn.disabled = false;
            this.submitBtn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Submit Application';
        }
    },
    
    // Reset form to initial state
    resetForm() {
        this.form.reset();
        
        // Remove all validation classes
        const formControls = this.form.querySelectorAll('.form-control, .form-select, .form-check-input');
        formControls.forEach(control => {
            control.classList.remove('is-valid', 'is-invalid');
        });
        
        // Clear any character counts
        const charCounts = this.form.querySelectorAll('.char-count');
        charCounts.forEach(count => count.remove());
        
        console.log('Form reset successfully');
    }
};

// Enhanced form validation with Bootstrap classes
function enhanceBootstrapValidation() {
    // Custom validation styles
    const style = document.createElement('style');
    style.textContent = `
        .was-validated .form-control:valid,
        .was-validated .form-select:valid {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%23198754' d='m2.3 6.73.94-.94 1.38 1.38.94-.94-2.32-2.32-.94.94L1.38 5.8z'/%3e%3c/svg%3e");
        }
    `;
    document.head.appendChild(style);
}

// Accessibility enhancements
function enhanceAccessibility() {
    // Add ARIA labels and descriptions
    const formControls = document.querySelectorAll('.form-control, .form-select');
    formControls.forEach(control => {
        const label = control.parentNode.querySelector('label');
        if (label) {
            control.setAttribute('aria-labelledby', label.id || `label-${control.id}`);
        }
        
        // Add required attribute to ARIA
        if (control.hasAttribute('required')) {
            control.setAttribute('aria-required', 'true');
        }
    });
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    ApplicationForm.init();
    enhanceBootstrapValidation();
    enhanceAccessibility();
    
    // Add fade-in animation to main content
    document.querySelector('.container').classList.add('fade-in');
});

// Global error handling
window.addEventListener('error', function(e) {
    console.error('JavaScript Error:', e.error);
    ApplicationForm.showAlert('An unexpected error occurred. Please refresh the page and try again.', 'danger');
});

// Export for potential testing
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ApplicationForm;
}
