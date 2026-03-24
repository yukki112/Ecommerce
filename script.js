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
    
    let regionData = [];
    let provinceData = [];
    let cityData = [];
    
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
                regionData = data;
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
                        provinceData = data;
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
                        zipCodeInput.value = '';
                    });
            } else {
                provinceSelect.disabled = true;
                citySelect.disabled = true;
                barangaySelect.disabled = true;
                provinceSelect.innerHTML = '<option value="">Select Province</option>';
                citySelect.innerHTML = '<option value="">Select City</option>';
                barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
                zipCodeInput.value = '';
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
                        cityData = data;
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
                        zipCodeInput.value = '';
                    });
            } else {
                citySelect.disabled = true;
                barangaySelect.disabled = true;
                citySelect.innerHTML = '<option value="">Select City</option>';
                barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
                zipCodeInput.value = '';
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
                
                Promise.all([
                    fetch(`api/get_addresses.php?action=get_barangays&city_code=${cityCode}`).then(res => res.json()),
                    fetch(`api/get_addresses.php?action=get_zipcode&city_code=${cityCode}`).then(res => res.json())
                ]).then(([barangays, zipData]) => {
                    barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
                    barangays.forEach(barangay => {
                        const option = document.createElement('option');
                        option.value = barangay;
                        option.textContent = barangay;
                        barangaySelect.appendChild(option);
                    });
                    if (zipData.zip_code) {
                        zipCodeInput.value = zipData.zip_code;
                        addHiddenInput('zip_code', zipData.zip_code);
                    }
                });
            } else {
                barangaySelect.disabled = true;
                barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
                zipCodeInput.value = '';
            }
        });
    }
    
    // Barangay change
    if (barangaySelect) {
        barangaySelect.addEventListener('change', function() {
            addHiddenInput('barangay', this.value);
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
        
        if (!region) { showToast('Please select a region', 'error'); return false; }
        if (!province) { showToast('Please select a province', 'error'); return false; }
        if (!city) { showToast('Please select a city/municipality', 'error'); return false; }
        if (!barangay) { showToast('Please select a barangay', 'error'); return false; }
        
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