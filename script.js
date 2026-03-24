// script.js
document.addEventListener('DOMContentLoaded', () => {
    // ========== DREAM THEME TOGGLE ==========
    const themeToggle = document.getElementById('themeToggle');
    const currentTheme = localStorage.getItem('dreamTheme') || 'dream-light';
    
    function setTheme(theme) {
        document.body.classList.remove('dream-light', 'dream-dark');
        document.body.classList.add(theme);
        localStorage.setItem('dreamTheme', theme);
        
        const themeText = themeToggle?.querySelector('.theme-text');
        if (themeText) {
            themeText.textContent = theme === 'dream-light' ? 'Dream Light' : 'Dream Dark';
        }
    }
    
    if (themeToggle) {
        setTheme(currentTheme);
        themeToggle.addEventListener('click', () => {
            const newTheme = document.body.classList.contains('dream-light') ? 'dream-dark' : 'dream-light';
            setTheme(newTheme);
            showToast(`✨ ${newTheme === 'dream-light' ? 'Dream Light' : 'Dream Dark'} theme activated ✨`, 'success');
        });
    }
    
    // Toast notification system
    const toast = document.getElementById('toastMessage');
    
    function showToast(message, type = 'info') {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.remove('error-toast', 'success-toast');
        if (type === 'error') toast.classList.add('error-toast');
        if (type === 'success') toast.classList.add('success-toast');
        toast.classList.add('show');
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3200);
    }
    
    // Password visibility toggle
    const toggleIcons = document.querySelectorAll('.toggle-password');
    toggleIcons.forEach(icon => {
        icon.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (input) {
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            }
        });
    });
    
    // ========== PHILIPPINE ADDRESS API ==========
    const regionSelect = document.getElementById('region');
    const provinceSelect = document.getElementById('province');
    const citySelect = document.getElementById('city');
    const barangaySelect = document.getElementById('barangay');
    const zipCodeInput = document.getElementById('zipCode');
    
    // Hidden inputs for storing codes and names
    function addHiddenInput(name, value) {
        let input = document.querySelector(`input[name="${name}"]`);
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            document.getElementById('registerForm').appendChild(input);
        }
        input.value = value;
    }
    
    // Load regions
    if (regionSelect) {
        fetch('api/get_addresses.php?action=get_regions')
            .then(res => res.json())
            .then(data => {
                regionSelect.innerHTML = '<option value="">Select Region</option>';
                data.forEach(region => {
                    const option = document.createElement('option');
                    option.value = region.region_code;
                    option.textContent = region.region_name;
                    option.setAttribute('data-name', region.region_name);
                    regionSelect.appendChild(option);
                });
                regionSelect.disabled = false;
            })
            .catch(err => console.error('Error loading regions:', err));
    }
    
    // Region change
    if (regionSelect) {
        regionSelect.addEventListener('change', function() {
            const regionCode = this.value;
            const regionName = this.options[this.selectedIndex]?.getAttribute('data-name') || '';
            addHiddenInput('region', regionCode);
            addHiddenInput('region_name', regionName);
            
            if (regionCode) {
                provinceSelect.disabled = false;
                provinceSelect.innerHTML = '<option value="">Loading...</option>';
                
                fetch(`api/get_addresses.php?action=get_provinces&region_code=${regionCode}`)
                    .then(res => res.json())
                    .then(data => {
                        provinceSelect.innerHTML = '<option value="">Select Province</option>';
                        data.forEach(province => {
                            const option = document.createElement('option');
                            option.value = province.province_code;
                            option.textContent = province.province_name;
                            option.setAttribute('data-name', province.province_name);
                            provinceSelect.appendChild(option);
                        });
                        citySelect.disabled = true;
                        barangaySelect.disabled = true;
                        citySelect.innerHTML = '<option value="">Select City</option>';
                        barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
                    });
            } else {
                provinceSelect.disabled = true;
                citySelect.disabled = true;
                barangaySelect.disabled = true;
                provinceSelect.innerHTML = '<option value="">Select Province</option>';
                citySelect.innerHTML = '<option value="">Select City</option>';
                barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
            }
        });
    }
    
    // Province change
    if (provinceSelect) {
        provinceSelect.addEventListener('change', function() {
            const provinceCode = this.value;
            const provinceName = this.options[this.selectedIndex]?.getAttribute('data-name') || '';
            addHiddenInput('province', provinceCode);
            addHiddenInput('province_name', provinceName);
            
            if (provinceCode) {
                citySelect.disabled = false;
                citySelect.innerHTML = '<option value="">Loading...</option>';
                
                fetch(`api/get_addresses.php?action=get_cities&province_code=${provinceCode}`)
                    .then(res => res.json())
                    .then(data => {
                        citySelect.innerHTML = '<option value="">Select City/Municipality</option>';
                        data.forEach(city => {
                            const option = document.createElement('option');
                            option.value = city.city_code;
                            option.textContent = city.city_name;
                            option.setAttribute('data-name', city.city_name);
                            citySelect.appendChild(option);
                        });
                        barangaySelect.disabled = true;
                        barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
                    });
            } else {
                citySelect.disabled = true;
                barangaySelect.disabled = true;
                citySelect.innerHTML = '<option value="">Select City</option>';
                barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
            }
        });
    }
    
    // City change
    if (citySelect) {
        citySelect.addEventListener('change', function() {
            const cityCode = this.value;
            const cityName = this.options[this.selectedIndex]?.getAttribute('data-name') || '';
            addHiddenInput('city', cityCode);
            addHiddenInput('city_name', cityName);
            
            if (cityCode) {
                barangaySelect.disabled = false;
                barangaySelect.innerHTML = '<option value="">Loading...</option>';
                
                fetch(`api/get_addresses.php?action=get_barangays&city_code=${cityCode}`)
                    .then(res => res.json())
                    .then(data => {
                        barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
                        data.forEach(barangay => {
                            const option = document.createElement('option');
                            option.value = barangay;
                            option.textContent = barangay;
                            barangaySelect.appendChild(option);
                        });
                    });
            } else {
                barangaySelect.disabled = true;
                barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
            }
        });
    }
    
    // Barangay change
    if (barangaySelect) {
        barangaySelect.addEventListener('change', function() {
            addHiddenInput('barangay', this.value);
        });
    }
    
    // Zip code validation
    if (zipCodeInput) {
        zipCodeInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 4);
            if (this.value.length === 4) {
                addHiddenInput('zip_code', this.value);
            }
        });
    }
    
    // ========== PAYMENT METHOD HANDLING ==========
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const accountDetailsGroup = document.getElementById('accountDetailsGroup');
    
    paymentRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'cod') {
                accountDetailsGroup.style.display = 'none';
                document.getElementById('accountDetails').removeAttribute('required');
            } else {
                accountDetailsGroup.style.display = 'block';
                document.getElementById('accountDetails').setAttribute('required', 'required');
            }
        });
    });
    
    // ========== MULTI-STEP REGISTRATION ==========
    let currentStep = 1;
    const totalSteps = 3;
    
    const step1 = document.getElementById('step1');
    const step2 = document.getElementById('step2');
    const step3 = document.getElementById('step3');
    const prevBtn = document.getElementById('prevStep');
    const nextBtn = document.getElementById('nextStep');
    const submitBtn = document.getElementById('registerSubmitBtn');
    const steps = document.querySelectorAll('.step');
    
    function updateStepDisplay() {
        if (step1) step1.style.display = 'none';
        if (step2) step2.style.display = 'none';
        if (step3) step3.style.display = 'none';
        
        if (currentStep === 1 && step1) step1.style.display = 'block';
        if (currentStep === 2 && step2) step2.style.display = 'block';
        if (currentStep === 3 && step3) step3.style.display = 'block';
        
        if (prevBtn && nextBtn && submitBtn) {
            if (currentStep === 1) {
                prevBtn.style.display = 'none';
                nextBtn.style.display = 'flex';
                submitBtn.style.display = 'none';
            } else if (currentStep === totalSteps) {
                prevBtn.style.display = 'flex';
                nextBtn.style.display = 'none';
                submitBtn.style.display = 'flex';
            } else {
                prevBtn.style.display = 'flex';
                nextBtn.style.display = 'flex';
                submitBtn.style.display = 'none';
            }
        }
        
        steps.forEach((step, index) => {
            const stepNum = index + 1;
            step.classList.remove('active', 'completed');
            if (stepNum === currentStep) step.classList.add('active');
            else if (stepNum < currentStep) step.classList.add('completed');
        });
    }
    
    function validateStep1() {
        const fullname = document.getElementById('regFullname')?.value.trim();
        const username = document.getElementById('regUsername')?.value.trim();
        const email = document.getElementById('regEmail')?.value.trim();
        const phone = document.getElementById('regPhone')?.value.trim();
        const birthdate = document.getElementById('regBirthdate')?.value;
        const password = document.getElementById('regPassword')?.value;
        const confirmPass = document.getElementById('regConfirmPassword')?.value;
        
        if (!fullname) { showToast('Please enter your full name', 'error'); return false; }
        if (!username) { showToast('Please choose a username', 'error'); return false; }
        if (!email) { showToast('Please enter your email address', 'error'); return false; }
        if (!email.includes('@')) { showToast('Please enter a valid email address', 'error'); return false; }
        if (!phone) { showToast('Please enter your phone number', 'error'); return false; }
        if (!birthdate) { showToast('Please enter your date of birth', 'error'); return false; }
        if (!password) { showToast('Please create a password', 'error'); return false; }
        if (password.length < 6) { showToast('Password must be at least 6 characters', 'error'); return false; }
        if (password !== confirmPass) { showToast('Passwords do not match', 'error'); return false; }
        
        return true;
    }
    
    function validateStep2() {
        const region = document.getElementById('region')?.value;
        const province = document.getElementById('province')?.value;
        const city = document.getElementById('city')?.value;
        const barangay = document.getElementById('barangay')?.value;
        const zipCode = document.getElementById('zipCode')?.value.trim();
        
        if (!region) { showToast('Please select a region', 'error'); return false; }
        if (!province) { showToast('Please select a province', 'error'); return false; }
        if (!city) { showToast('Please select a city/municipality', 'error'); return false; }
        if (!barangay) { showToast('Please select a barangay', 'error'); return false; }
        if (!zipCode) { showToast('Please enter your zip code', 'error'); return false; }
        if (!/^\d{4}$/.test(zipCode)) { showToast('Zip code must be 4 digits', 'error'); return false; }
        
        return true;
    }
    
    function validateStep3() {
        const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
        const termsAccepted = document.getElementById('acceptTerms')?.checked;
        
        if (!paymentMethod) { showToast('Please select a payment method', 'error'); return false; }
        if (paymentMethod.value !== 'cod') {
            const accountDetails = document.getElementById('accountDetails')?.value.trim();
            if (!accountDetails) { showToast('Please enter your account details', 'error'); return false; }
        }
        if (!termsAccepted) { showToast('Please accept the terms & conditions', 'error'); return false; }
        
        return true;
    }
    
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            let isValid = false;
            if (currentStep === 1) isValid = validateStep1();
            if (currentStep === 2) isValid = validateStep2();
            
            if (isValid && currentStep < totalSteps) {
                currentStep++;
                updateStepDisplay();
                const formWrapper = document.querySelector('.scrollable-form');
                if (formWrapper) formWrapper.scrollTop = 0;
            }
        });
    }
    
    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (currentStep > 1) {
                currentStep--;
                updateStepDisplay();
                const formWrapper = document.querySelector('.scrollable-form');
                if (formWrapper) formWrapper.scrollTop = 0;
            }
        });
    }
    
    steps.forEach((step, index) => {
        step.addEventListener('click', () => {
            const targetStep = index + 1;
            if (targetStep < currentStep) {
                currentStep = targetStep;
                updateStepDisplay();
            } else if (targetStep === currentStep + 1 && currentStep === 1 && validateStep1()) {
                currentStep = targetStep;
                updateStepDisplay();
            } else if (targetStep === currentStep + 1 && currentStep === 2 && validateStep2()) {
                currentStep = targetStep;
                updateStepDisplay();
            }
        });
    });
    
    updateStepDisplay();
    
    // Forgot password handler
    const forgotLink = document.getElementById('forgotPasswordLink');
    if (forgotLink) {
        forgotLink.addEventListener('click', (e) => {
            e.preventDefault();
            showToast('Send a message to dreams@clairdelune.com to recover your key. 🌙', 'info');
        });
    }
    
    // Terms modal handler
    const termsTrigger = document.getElementById('termsModalTrigger');
    if (termsTrigger) {
        termsTrigger.addEventListener('click', (e) => {
            e.preventDefault();
            showToast('Clair de lune Terms: Embrace timeless elegance. Respect the moonlight. Enjoy curated treasures under the stars. 🌙', 'info');
        });
    }
});


// Add this to your script.js after the existing code

// ========== ENHANCED PAYMENT METHOD HANDLING ==========
const paymentCheckboxes = document.querySelectorAll('.payment-checkbox');
const accountDetailsContainer = document.getElementById('accountDetailsContainer');
const gcashDetails = document.getElementById('gcashDetails');
const mayaDetails = document.getElementById('mayaDetails');
const creditCardDetails = document.getElementById('creditCardDetails');

function updatePaymentDetails() {
    const selectedMethods = Array.from(paymentCheckboxes)
        .filter(cb => cb.checked)
        .map(cb => cb.value);
    
    // Show/hide account details container if any non-COD method is selected
    const hasNonCOD = selectedMethods.some(m => m !== 'cod');
    accountDetailsContainer.style.display = hasNonCOD ? 'block' : 'none';
    
    // Show/hide specific detail forms
    gcashDetails.style.display = selectedMethods.includes('gcash') ? 'block' : 'none';
    mayaDetails.style.display = selectedMethods.includes('maya') ? 'block' : 'none';
    creditCardDetails.style.display = selectedMethods.includes('credit_card') ? 'block' : 'none';
    
    // Update required attributes
    document.getElementById('gcashNumber').required = selectedMethods.includes('gcash');
    document.getElementById('mayaNumber').required = selectedMethods.includes('maya');
    document.getElementById('cardNumber').required = selectedMethods.includes('credit_card');
    document.getElementById('cardExpiry').required = selectedMethods.includes('credit_card');
    document.getElementById('cardCvv').required = selectedMethods.includes('credit_card');
    document.getElementById('cardName').required = selectedMethods.includes('credit_card');
    
    // Update card styling
    paymentCheckboxes.forEach(cb => {
        const card = cb.closest('.payment-option-card');
        if (cb.checked) {
            card.classList.add('selected');
        } else {
            card.classList.remove('selected');
        }
    });
}

// Add event listeners to checkboxes
paymentCheckboxes.forEach(checkbox => {
    checkbox.addEventListener('change', updatePaymentDetails);
});

// Credit Card Input Formatting
const cardNumberInput = document.getElementById('cardNumber');
const cardExpiryInput = document.getElementById('cardExpiry');
const cardCvvInput = document.getElementById('cardCvv');

if (cardNumberInput) {
    cardNumberInput.addEventListener('input', function(e) {
        let value = this.value.replace(/\D/g, '');
        if (value.length > 16) value = value.slice(0, 16);
        
        // Add spaces every 4 digits
        let formatted = '';
        for (let i = 0; i < value.length; i++) {
            if (i > 0 && i % 4 === 0) formatted += ' ';
            formatted += value[i];
        }
        this.value = formatted;
    });
}

if (cardExpiryInput) {
    cardExpiryInput.addEventListener('input', function(e) {
        let value = this.value.replace(/\D/g, '');
        if (value.length > 4) value = value.slice(0, 4);
        
        if (value.length >= 2) {
            let month = value.slice(0, 2);
            if (parseInt(month) > 12) month = '12';
            if (value.length === 2) {
                this.value = month + '/';
            } else if (value.length === 3) {
                this.value = month + '/' + value.slice(2);
            } else if (value.length === 4) {
                this.value = month + '/' + value.slice(2);
            }
        } else {
            this.value = value;
        }
    });
}

if (cardCvvInput) {
    cardCvvInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/\D/g, '').slice(0, 4);
    });
}

// GCash and Maya number formatting
const gcashInput = document.getElementById('gcashNumber');
const mayaInput = document.getElementById('mayaNumber');

function formatMobileNumber(input) {
    input.addEventListener('input', function(e) {
        let value = this.value.replace(/\D/g, '');
        if (value.length > 11) value = value.slice(0, 11);
        
        if (value.length >= 4) {
            let area = value.slice(0, 4);
            let rest = value.slice(4);
            this.value = area + ' ' + rest;
        } else {
            this.value = value;
        }
    });
}

if (gcashInput) formatMobileNumber(gcashInput);
if (mayaInput) formatMobileNumber(mayaInput);

// Update validateStep3 function
function validateStep3() {
    const selectedMethods = Array.from(paymentCheckboxes)
        .filter(cb => cb.checked)
        .map(cb => cb.value);
    
    if (selectedMethods.length === 0) {
        showToast('Please select at least one payment method', 'error');
        return false;
    }
    
    // Validate GCash
    if (selectedMethods.includes('gcash')) {
        const gcashNum = document.getElementById('gcashNumber')?.value.trim();
        if (!gcashNum) {
            showToast('Please enter your GCash number', 'error');
            return false;
        }
        const digits = gcashNum.replace(/\D/g, '');
        if (digits.length !== 11) {
            showToast('GCash number must be 11 digits', 'error');
            return false;
        }
    }
    
    // Validate Maya
    if (selectedMethods.includes('maya')) {
        const mayaNum = document.getElementById('mayaNumber')?.value.trim();
        if (!mayaNum) {
            showToast('Please enter your Maya number', 'error');
            return false;
        }
        const digits = mayaNum.replace(/\D/g, '');
        if (digits.length !== 11) {
            showToast('Maya number must be 11 digits', 'error');
            return false;
        }
    }
    
    // Validate Credit Card
    if (selectedMethods.includes('credit_card')) {
        const cardNum = document.getElementById('cardNumber')?.value.trim();
        const cardExpiry = document.getElementById('cardExpiry')?.value.trim();
        const cardCvv = document.getElementById('cardCvv')?.value.trim();
        const cardName = document.getElementById('cardName')?.value.trim();
        
        if (!cardNum) {
            showToast('Please enter your credit card number', 'error');
            return false;
        }
        if (cardNum.replace(/\D/g, '').length !== 16) {
            showToast('Credit card number must be 16 digits', 'error');
            return false;
        }
        if (!cardExpiry) {
            showToast('Please enter card expiry date', 'error');
            return false;
        }
        if (!/^\d{2}\/\d{2}$/.test(cardExpiry)) {
            showToast('Expiry date must be in MM/YY format', 'error');
            return false;
        }
        if (!cardCvv) {
            showToast('Please enter CVV', 'error');
            return false;
        }
        if (cardCvv.length < 3) {
            showToast('CVV must be 3-4 digits', 'error');
            return false;
        }
        if (!cardName) {
            showToast('Please enter cardholder name', 'error');
            return false;
        }
    }
    
    const termsAccepted = document.getElementById('acceptTerms')?.checked;
    if (!termsAccepted) {
        showToast('Please accept the terms & conditions', 'error');
        return false;
    }
    
    return true;
}