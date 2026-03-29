<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Privacy Policy - LunarMovie</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&family=Playfair+Display:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #0a0c12;
            color: #edeef2;
            transition: background 0.3s ease, color 0.2s ease;
            overflow-x: hidden;
        }

        :root {
            --bg-dark: #0a0c12;
            --surface: #12151e;
            --surface-elevated: #1a1f2a;
            --primary-glow: #c0b9ff;
            --moon-accent: #e2ddf5;
            --moon-gold: #f3e5ab;
            --moon-silver: #b9b3e6;
            --text-light: #f0f2fa;
            --text-muted: #9ca3af;
            --border-dim: #2a2e3a;
            --card-bg: rgba(18, 21, 30, 0.95);
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }
        body.light-theme {
            --bg-dark: #fef5e8;
            --surface: #ffffff;
            --surface-elevated: #fff9f0;
            --primary-glow: #7c3aed;
            --moon-gold: #b87c4f;
            --moon-silver: #8b5e3c;
            --text-light: #2c241a;
            --text-muted: #6b5a48;
            --border-dim: #e8ddd0;
            --card-bg: rgba(255, 255, 255, 0.96);
        }
        body {
            background: var(--bg-dark);
            color: var(--text-light);
        }

        /* Cosmic background */
        .cosmic-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }
        .moon-large {
            position: absolute;
            top: 5%;
            right: -2%;
            width: 550px;
            height: 550px;
            background: radial-gradient(circle, rgba(192,185,255,0.2) 0%, rgba(192,185,255,0.05) 40%, transparent 70%);
            border-radius: 50%;
            filter: blur(35px);
            animation: moonGlowSlow 8s ease-in-out infinite alternate;
        }
        .cloud-left {
            position: absolute;
            bottom: 10%;
            left: -5%;
            width: 300px;
            height: 180px;
            background: radial-gradient(ellipse, rgba(192,185,255,0.08) 0%, transparent 70%);
            border-radius: 60% 40% 50% 50%;
            filter: blur(25px);
            animation: cloudFloat 20s ease-in-out infinite;
        }
        .cloud-right {
            position: absolute;
            top: 20%;
            left: 60%;
            width: 400px;
            height: 200px;
            background: radial-gradient(ellipse, rgba(192,185,255,0.06) 0%, transparent 70%);
            border-radius: 50% 50% 40% 60%;
            filter: blur(30px);
            animation: cloudFloat 25s ease-in-out infinite reverse;
        }
        .stars {
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: radial-gradient(2px 2px at 20px 30px, #fff, rgba(0,0,0,0)),
                              radial-gradient(1px 1px at 80px 150px, #fff, rgba(0,0,0,0));
            background-size: 200px 200px, 150px 150px;
            background-repeat: repeat;
            opacity: 0.3;
            animation: twinkle 3s ease-in-out infinite alternate;
        }
        body.light-theme .stars { opacity: 0.15; }
        body.light-theme .moon-large { background: radial-gradient(circle, rgba(124,58,237,0.12) 0%, rgba(124,58,237,0.03) 50%, transparent 70%); }
        @keyframes moonGlowSlow {
            0% { opacity: 0.4; transform: scale(0.98); }
            100% { opacity: 0.8; transform: scale(1.02); }
        }
        @keyframes cloudFloat {
            0% { transform: translateX(0px) translateY(0px); }
            50% { transform: translateX(25px) translateY(-15px); }
            100% { transform: translateX(-10px) translateY(10px); }
        }
        @keyframes twinkle {
            0% { opacity: 0.2; }
            100% { opacity: 0.5; }
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            position: relative;
            z-index: 2;
        }

        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(10, 12, 18, 0.92);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(192,185,255,0.25);
            padding: 0.8rem 0;
        }
        body.light-theme .header {
            background: rgba(254, 245, 232, 0.94);
            border-bottom-color: rgba(124, 58, 237, 0.2);
        }
        .nav-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.2rem;
        }
        .logo-area {
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            text-decoration: none;
        }
        .logo-img {
            width: 52px;
            height: 52px;
            object-fit: contain;
            filter: drop-shadow(0 0 10px rgba(192,185,255,0.6));
            transition: all 0.3s;
        }
        .logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem;
            font-weight: 800;
            background: linear-gradient(135deg, #e8e2ff, #c0b9ff, #d9c8ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .action-buttons {
            display: flex;
            gap: 0.8rem;
            align-items: center;
        }
        .theme-toggle, .home-btn, .profile-btn, .watchlist-btn, .logout-btn, .terms-btn {
            background: transparent;
            border: 1px solid rgba(192,185,255,0.4);
            padding: 0.55rem 1.2rem;
            border-radius: 40px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.25s;
            color: var(--text-light);
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .theme-toggle {
            cursor: pointer;
        }
        .home-btn, .profile-btn, .watchlist-btn, .terms-btn {
            background: transparent;
        }
        .logout-btn {
            background: linear-gradient(135deg, #c0b9ff, #a89eff);
            border: none;
            color: #0a0c12;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(192,185,255,0.3);
        }
        body.light-theme .logout-btn {
            background: linear-gradient(135deg, #7c3aed, #9b6dff);
            color: white;
        }
        .profile-img {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-glow);
        }

        /* Privacy Policy specific styles */
        .privacy-hero {
            text-align: center;
            margin: 3rem 0 2rem;
        }
        .privacy-hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--text-light), var(--moon-silver));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 1rem;
        }
        .privacy-hero p {
            color: var(--text-muted);
            font-size: 1rem;
            max-width: 700px;
            margin: 0 auto;
        }
        .last-updated {
            display: inline-block;
            background: rgba(192,185,255,0.15);
            padding: 0.4rem 1.2rem;
            border-radius: 40px;
            font-size: 0.8rem;
            margin-top: 1rem;
            backdrop-filter: blur(4px);
        }
        .privacy-card {
            background: var(--card-bg);
            backdrop-filter: blur(8px);
            border-radius: 32px;
            border: 1px solid rgba(192,185,255,0.25);
            padding: 2.5rem;
            margin: 2rem 0 4rem;
            transition: all 0.3s ease;
        }
        .privacy-section {
            margin-bottom: 2.5rem;
        }
        .privacy-section:last-child {
            margin-bottom: 0;
        }
        .privacy-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: var(--primary-glow);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .privacy-section h2 i {
            font-size: 1.4rem;
        }
        .privacy-section p {
            color: var(--text-light);
            line-height: 1.7;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }
        .privacy-section ul {
            margin: 1rem 0 1rem 2rem;
            color: var(--text-light);
            line-height: 1.7;
        }
        .privacy-section li {
            margin-bottom: 0.5rem;
        }
        .privacy-section .highlight {
            background: rgba(192,185,255,0.1);
            padding: 1rem;
            border-radius: 20px;
            border-left: 4px solid var(--primary-glow);
            margin: 1rem 0;
        }
        .privacy-badge {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(192,185,255,0.2);
        }
        .privacy-badge i {
            font-size: 2rem;
            color: var(--primary-glow);
            margin-bottom: 0.5rem;
        }
        .privacy-badge p {
            color: var(--text-muted);
            font-size: 0.85rem;
        }
        .cookie-note {
            background: rgba(192,185,255,0.08);
            border-radius: 24px;
            padding: 1.2rem;
            margin-top: 1rem;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: space-between;
        }
        .cookie-note p {
            margin-bottom: 0;
            flex: 1;
        }
        .cookie-btn {
            background: linear-gradient(135deg, var(--primary-glow), var(--moon-silver));
            border: none;
            padding: 0.5rem 1.2rem;
            border-radius: 40px;
            color: #0a0c12;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        body.light-theme .cookie-btn {
            color: white;
            background: linear-gradient(135deg, #7c3aed, #9b6dff);
        }
        .cookie-btn:hover {
            transform: scale(1.02);
            opacity: 0.9;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 1.2rem;
            }
            .privacy-card {
                padding: 1.5rem;
            }
            .privacy-hero h1 {
                font-size: 2.2rem;
            }
            .privacy-section h2 {
                font-size: 1.3rem;
            }
            .nav-flex {
                flex-direction: column;
                align-items: stretch;
            }
            .action-buttons {
                justify-content: center;
                flex-wrap: wrap;
            }
            .logo-area {
                justify-content: center;
            }
            .cookie-note {
                flex-direction: column;
                text-align: center;
            }
        }
        @media (max-width: 480px) {
            .privacy-section ul {
                margin-left: 1rem;
            }
            .action-buttons button, .action-buttons a {
                padding: 0.45rem 1rem;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
<div class="cosmic-bg">
    <div class="moon-large"></div>
    <div class="cloud-left"></div>
    <div class="cloud-right"></div>
    <div class="stars"></div>
</div>

<div class="header">
    <div class="container nav-flex">
        <a href="index.php" class="logo-area" style="text-decoration: none;">
            <img src="assets/images/logo2.png" alt="LunarMovie" class="logo-img" onerror="this.src='https://placehold.co/52x52/c0b9ff/0a0c12?text=🌙'">
            <span class="logo-text">LunarMovie</span>
        </a>
        <div class="action-buttons">
            <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i> Moonlight</button>
            <a href="index.php" class="home-btn" style="background: transparent; border: 1px solid rgba(192,185,255,0.4);">
                <i class="fas fa-home"></i> Home
            </a>
            <a href="watchlist.php" class="watchlist-btn">
                <i class="fas fa-heart"></i> Watchlist
            </a>
            <a href="profile.php" class="profile-btn">
                <i class="fas fa-user-circle"></i> Profile
            </a>
            <a href="terms.php" class="terms-btn">
                <i class="fas fa-file-contract"></i> Terms
            </a>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</div>

<main class="container">
    <div class="privacy-hero">
        <h1><i class="fas fa-shield-alt"></i> Privacy Policy</h1>
        <p>Your privacy matters to us. Learn how we collect, use, and protect your information when you use LunarMovie.</p>
        <div class="last-updated">
            <i class="far fa-calendar-alt"></i> Last Updated: March 28, 2026
        </div>
    </div>

    <div class="privacy-card">
        <div class="privacy-section">
            <h2><i class="fas fa-database"></i> 1. Information Collection</h2>
            <p>LunarMovie is committed to protecting your privacy. We operate on a minimal-data philosophy:</p>
            <ul>
                <li><strong>No automatic personal data collection:</strong> We do not collect personal information simply by visiting our site.</li>
                <li><strong>Voluntary information:</strong> If you choose to contact us via our contact form, submit feedback, request a movie, or create an account, we may collect information such as your name, email address, and any details you provide.</li>
                <li><strong>Account data:</strong> When you register for an account, we store your username, email, and encrypted password to authenticate your access and maintain your watchlist and preferences.</li>
                <li><strong>Usage analytics:</strong> We may collect anonymous usage data (such as pages visited, time spent) to improve our services, but this data is not linked to your personal identity unless you are logged in.</li>
            </ul>
            <div class="highlight">
                <i class="fas fa-user-secret"></i> <strong>We do not sell, rent, or trade your personal information</strong> with third parties for marketing purposes. Any data collected is used solely to enhance your experience on LunarMovie.
            </div>
        </div>

        <div class="privacy-section">
            <h2><i class="fas fa-cookie-bite"></i> 2. Cookies and Tracking</h2>
            <p>LunarMovie uses cookies and similar tracking technologies to improve website performance, remember your preferences, and provide a seamless experience.</p>
            <ul>
                <li><strong>Essential cookies:</strong> Required for basic functionality such as login sessions, watchlist management, and theme preferences.</li>
                <li><strong>Analytics cookies:</strong> We may use first-party analytics to understand how users interact with our site, helping us identify areas for improvement.</li>
                <li><strong>No cross-site tracking:</strong> We do not share cookie data with third-party advertisers or use tracking pixels for behavioral advertising.</li>
                <li><strong>Your choice:</strong> You can manage cookie preferences through your browser settings. However, disabling essential cookies may affect site functionality.</li>
            </ul>
            <div class="cookie-note" id="cookieConsent">
                <p><i class="fas fa-info-circle"></i> We use cookies to enhance your experience. By continuing to use LunarMovie, you consent to our use of cookies as described in this policy.</p>
                <button class="cookie-btn" id="acceptCookies">Accept & Continue</button>
            </div>
        </div>

        <div class="privacy-section">
            <h2><i class="fas fa-external-link-alt"></i> 3. Third-Party Links</h2>
            <p>LunarMovie may contain links to external websites, including but not limited to movie sources, trailers, and partner sites. Please be aware that:</p>
            <ul>
                <li>We do not control, operate, or assume responsibility for the content, privacy practices, or security of any third-party websites.</li>
                <li>Clicking on external links will direct you away from LunarMovie, and any information you provide on those sites is governed by their own privacy policies.</li>
                <li>We encourage you to review the privacy policies of any third-party sites you visit to understand how they handle your data.</li>
            </ul>
            <p>LunarMovie is not liable for any damages or losses arising from your interactions with third-party websites linked from our platform.</p>
        </div>

        <div class="privacy-section">
            <h2><i class="fas fa-lock"></i> 4. Data Protection</h2>
            <p>We take reasonable and appropriate measures to protect any information you share with us from unauthorized access, disclosure, alteration, or destruction.</p>
            <ul>
                <li><strong>Encryption:</strong> Sensitive data (such as passwords) is encrypted using industry-standard hashing algorithms before storage.</li>
                <li><strong>Access controls:</strong> Only authorized personnel have access to user data, and only for legitimate operational purposes.</li>
                <li><strong>Regular security reviews:</strong> We periodically review our security practices to ensure your data remains protected.</li>
                <li><strong>Data retention:</strong> We retain your personal data only as long as necessary to provide services or as required by law. You may request deletion of your account and associated data at any time.</li>
            </ul>
            <div class="highlight">
                <i class="fas fa-shield-virus"></i> <strong>Important:</strong> While we strive to use commercially acceptable means to protect your information, no method of transmission over the Internet or electronic storage is 100% secure. We cannot guarantee absolute security.
            </div>
        </div>

        <div class="privacy-section">
            <h2><i class="fas fa-child"></i> 5. Children's Privacy</h2>
            <p>LunarMovie does not knowingly collect personal information from children under the age of 13. If you are a parent or guardian and believe your child has provided us with personal information without your consent, please contact us immediately. We will take steps to remove such information from our systems.</p>
            <p>Our services are intended for general audiences, and we encourage parents to monitor their children's online activities.</p>
        </div>

        <div class="privacy-section">
            <h2><i class="fas fa-user-check"></i> 6. Your Rights & Choices</h2>
            <p>Depending on your location, you may have certain rights regarding your personal data, including:</p>
            <ul>
                <li><strong>Access:</strong> Request a copy of the personal data we hold about you.</li>
                <li><strong>Correction:</strong> Request correction of inaccurate or incomplete information.</li>
                <li><strong>Deletion:</strong> Request deletion of your account and associated data (subject to legal obligations).</li>
                <li><strong>Opt-out:</strong> Opt out of non-essential communications or data collection.</li>
            </ul>
            <p>To exercise any of these rights, please contact us at <strong>privacy@lunarmovie.com</strong>. We will respond to your request within a reasonable timeframe.</p>
        </div>

        <div class="privacy-section">
            <h2><i class="fas fa-sync-alt"></i> 7. Updates to This Policy</h2>
            <p>This Privacy Policy may be updated periodically to reflect changes in our practices, technology, legal requirements, or other factors. We will notify users of material changes by:</p>
            <ul>
                <li>Updating the "Last Updated" date at the top of this page.</li>
                <li>Posting a prominent notice on our website for significant changes.</li>
                <li>Sending an email notification to registered users when appropriate.</li>
            </ul>
            <p>Your continued use of LunarMovie after any modifications indicates your acceptance of the updated Privacy Policy. We encourage you to review this page regularly to stay informed about how we protect your information.</p>
        </div>

        <div class="privacy-section">
            <h2><i class="fas fa-envelope"></i> 8. Contact Us</h2>
            <p>If you have any questions, concerns, or requests regarding this Privacy Policy or our data practices, please reach out to us:</p>
            <div class="highlight">
                <i class="fas fa-envelope"></i> <strong>Email:</strong> privacy@lunarmovie.com<br>
                <i class="fas fa-envelope"></i> <strong>General Inquiries:</strong> support@lunarmovie.com<br>
                <i class="fas fa-globe"></i> <strong>Website:</strong> https://lunarmovie.com/contact<br>
                <i class="fas fa-clock"></i> <strong>Response Time:</strong> We aim to respond within 5-7 business days.
            </div>
            <p>For data deletion requests, please include "Account Deletion Request" in the subject line along with your registered email address to help us process your request efficiently.</p>
        </div>

        <div class="privacy-badge">
            <i class="fas fa-moon"></i>
            <p>LunarMovie is committed to transparency and protecting your privacy. Stream with confidence.</p>
            <p style="margin-top: 0.5rem; font-size: 0.75rem;">© 2026 LunarMovie — Your privacy, our priority.</p>
        </div>
    </div>
</main>

<script>
    // Theme Toggle functionality (matching reference design)
    const themeToggle = document.getElementById('themeToggle');
    if(themeToggle) {
        // Load saved theme
        const savedTheme = localStorage.getItem('lunarmovie-theme');
        if(savedTheme === 'light') {
            document.body.classList.add('light-theme');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light';
        }
        
        themeToggle.addEventListener('click', () => { 
            document.body.classList.toggle('light-theme'); 
            const icon = themeToggle.querySelector('i'); 
            if(document.body.classList.contains('light-theme')) { 
                icon.className = 'fas fa-sun'; 
                themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light'; 
                localStorage.setItem('lunarmovie-theme', 'light');
            } else { 
                icon.className = 'fas fa-moon'; 
                themeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight'; 
                localStorage.setItem('lunarmovie-theme', 'dark');
            } 
        });
    }
    
    // Cookie consent handling
    const cookieConsent = document.getElementById('cookieConsent');
    const acceptCookiesBtn = document.getElementById('acceptCookies');
    
    // Check if user already accepted cookies
    if(localStorage.getItem('cookieConsentAccepted') === 'true') {
        if(cookieConsent) cookieConsent.style.display = 'none';
    }
    
    if(acceptCookiesBtn) {
        acceptCookiesBtn.addEventListener('click', () => {
            localStorage.setItem('cookieConsentAccepted', 'true');
            if(cookieConsent) {
                cookieConsent.style.transition = 'opacity 0.3s ease';
                cookieConsent.style.opacity = '0';
                setTimeout(() => {
                    cookieConsent.style.display = 'none';
                }, 300);
            }
        });
    }
    
    // Optional: Add smooth animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }
    `;
    document.head.appendChild(style);
    
    // Small toast utility for any future interactions
    function showToast(message) {
        const toast = document.createElement('div');
        toast.className = 'toast-message';
        toast.innerHTML = message;
        toast.style.position = 'fixed';
        toast.style.bottom = '30px';
        toast.style.left = '50%';
        toast.style.transform = 'translateX(-50%)';
        toast.style.background = 'var(--surface-elevated)';
        toast.style.backdropFilter = 'blur(12px)';
        toast.style.padding = '12px 28px';
        toast.style.borderRadius = '60px';
        toast.style.zIndex = '1000';
        toast.style.borderLeft = '5px solid var(--primary-glow)';
        toast.style.fontWeight = '500';
        toast.style.boxShadow = '0 10px 25px rgba(0,0,0,0.3)';
        toast.style.color = 'var(--text-light)';
        toast.style.animation = 'slideUp 0.3s ease';
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 2000);
    }
    
    // Optional: Add hover effects or any additional interactivity
    console.log('Privacy Policy page loaded — LunarMovie values your privacy');
</script>
</body>
</html>