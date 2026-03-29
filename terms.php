<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Terms of Service - LunarMovie</title>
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
        .theme-toggle, .home-btn, .profile-btn, .watchlist-btn, .logout-btn {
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
        .home-btn, .profile-btn, .watchlist-btn {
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

        /* Terms of Service specific styles */
        .terms-hero {
            text-align: center;
            margin: 3rem 0 2rem;
        }
        .terms-hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--text-light), var(--moon-silver));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 1rem;
        }
        .terms-hero p {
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
        .terms-card {
            background: var(--card-bg);
            backdrop-filter: blur(8px);
            border-radius: 32px;
            border: 1px solid rgba(192,185,255,0.25);
            padding: 2.5rem;
            margin: 2rem 0 4rem;
            transition: all 0.3s ease;
        }
        .terms-section {
            margin-bottom: 2.5rem;
        }
        .terms-section:last-child {
            margin-bottom: 0;
        }
        .terms-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: var(--primary-glow);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .terms-section h2 i {
            font-size: 1.4rem;
        }
        .terms-section p {
            color: var(--text-light);
            line-height: 1.7;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }
        .terms-section ul {
            margin: 1rem 0 1rem 2rem;
            color: var(--text-light);
            line-height: 1.7;
        }
        .terms-section li {
            margin-bottom: 0.5rem;
        }
        .terms-section .highlight {
            background: rgba(192,185,255,0.1);
            padding: 1rem;
            border-radius: 20px;
            border-left: 4px solid var(--primary-glow);
            margin: 1rem 0;
        }
        .acceptance-badge {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(192,185,255,0.2);
        }
        .acceptance-badge i {
            font-size: 2rem;
            color: var(--primary-glow);
            margin-bottom: 0.5rem;
        }
        .acceptance-badge p {
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 1.2rem;
            }
            .terms-card {
                padding: 1.5rem;
            }
            .terms-hero h1 {
                font-size: 2.2rem;
            }
            .terms-section h2 {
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
        }
        @media (max-width: 480px) {
            .terms-section ul {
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
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</div>

<main class="container">
    <div class="terms-hero">
        <h1><i class="fas fa-file-contract"></i> Terms of Service</h1>
        <p>Please read these terms carefully before using LunarMovie. By accessing our platform, you agree to be bound by these conditions.</p>
        <div class="last-updated">
            <i class="far fa-calendar-alt"></i> Last Updated: March 28, 2026
        </div>
    </div>

    <div class="terms-card">
        <div class="terms-section">
            <h2><i class="fas fa-check-circle"></i> 1. Acceptance of Terms</h2>
            <p>By accessing or using LunarMovie ("the Site", "we", "our", "us"), you agree to comply with and be bound by these Terms of Service. If you do not agree with any part of these terms, please do not use our website or services. Your continued use of the Site constitutes acceptance of any updates or modifications to these terms.</p>
            <div class="highlight">
                <i class="fas fa-gavel"></i> <strong>Legal Agreement:</strong> These terms form a legally binding agreement between you and LunarMovie. By using our service, you acknowledge that you have read, understood, and agree to be bound by this agreement.
            </div>
        </div>

        <div class="terms-section">
            <h2><i class="fas fa-database"></i> 2. Content & Copyright</h2>
            <p>All content available on LunarMovie, including but not limited to videos, images, thumbnails, descriptions, and metadata, is sourced from publicly available internet sources. We do not store, host, or claim ownership of any media files on our servers. LunarMovie acts solely as a search and aggregation platform that provides links to third-party content.</p>
            <ul>
                <li>All trademarks, logos, and copyrighted materials belong to their respective owners.</li>
                <li>We do not host any copyrighted content on our infrastructure.</li>
                <li>If you believe any content infringes upon your copyright, please contact us with proper documentation, and we will address your concern promptly.</li>
                <li>LunarMovie does not endorse, guarantee, or assume responsibility for the accuracy or legality of third-party content.</li>
            </ul>
        </div>

        <div class="terms-section">
            <h2><i class="fas fa-ban"></i> 3. Usage Restrictions</h2>
            <p>You agree to use LunarMovie only for lawful purposes and in a manner that does not infringe upon the rights of others or restrict or inhibit anyone else's use and enjoyment of the Site. Prohibited activities include, but are not limited to:</p>
            <ul>
                <li>Using the Site for any illegal activity or to violate any applicable laws or regulations.</li>
                <li>Attempting to bypass, disrupt, or overload our systems or networks.</li>
                <li>Uploading, transmitting, or distributing malicious software, viruses, or harmful code.</li>
                <li>Harvesting or collecting user data without explicit consent.</li>
                <li>Impersonating any person or entity, or falsely stating or misrepresenting your affiliation with a person or entity.</li>
                <li>Interfering with the proper functioning of the Site, including through the use of automated scripts or bots.</li>
            </ul>
            <p>Violation of these restrictions may result in immediate termination of your access and potential legal action.</p>
        </div>

        <div class="terms-section">
            <h2><i class="fas fa-shield-alt"></i> 4. Disclaimer of Liability</h2>
            <p>LunarMovie provides the website and its content on an "as is" and "as available" basis without any warranties of any kind, either express or implied. To the fullest extent permitted by law, we disclaim all warranties, including but not limited to merchantability, fitness for a particular purpose, and non-infringement.</p>
            <div class="highlight">
                <i class="fas fa-exclamation-triangle"></i> <strong>Limitation of Liability:</strong> In no event shall LunarMovie, its owners, affiliates, or contributors be liable for any indirect, incidental, special, consequential, or punitive damages arising out of or related to your use of, or inability to use, the Site or its content. This includes, without limitation, damages for loss of profits, data, or other intangible losses, even if we have been advised of the possibility of such damages.
            </div>
            <p>We do not guarantee that the Site will be uninterrupted, secure, or error-free, nor do we guarantee the accuracy, reliability, or completeness of any content. You acknowledge that any reliance on such content is at your own risk.</p>
        </div>

        <div class="terms-section">
            <h2><i class="fas fa-edit"></i> 5. Changes to Terms</h2>
            <p>LunarMovie reserves the right to modify, update, or replace these Terms of Service at any time without prior notice. It is your responsibility to review this page periodically for changes. Your continued use of or access to the website following the posting of any changes constitutes acceptance of those modified terms.</p>
            <ul>
                <li>Material changes will be indicated by updating the "Last Updated" date at the top of this page.</li>
                <li>We may, but are not obligated to, provide additional notice via email or site notification for significant changes.</li>
                <li>If you do not agree to the revised terms, you must stop using the Site immediately.</li>
            </ul>
        </div>

        <div class="terms-section">
            <h2><i class="fas fa-user-secret"></i> 6. Privacy & User Accounts</h2>
            <p>Your use of LunarMovie is also governed by our Privacy Policy. By using our services, you consent to the collection and use of your information as described in the Privacy Policy. If you create an account, you are responsible for maintaining the confidentiality of your login credentials and for all activities that occur under your account.</p>
            <ul>
                <li>We reserve the right to suspend or terminate accounts that violate these terms.</li>
                <li>You must be at least 13 years old to use the Site, or have parental consent if required by your jurisdiction.</li>
                <li>We do not knowingly collect personal information from children under 13 without verifiable parental consent.</li>
            </ul>
        </div>

       

        <div class="terms-section">
            <h2><i class="fas fa-envelope"></i> 7. Contact Information</h2>
            <p>If you have any questions, concerns, or requests regarding these Terms of Service, please contact us at:</p>
            <div class="highlight">
                <i class="fas fa-envelope"></i> <strong>Email:</strong> legal@lunarmovie.com<br>
                <i class="fas fa-globe"></i> <strong>Website:</strong> https://lunarmovie.com/contact<br>
                <i class="fas fa-clock"></i> <strong>Response Time:</strong> We aim to respond within 5-7 business days.
            </div>
            <p>For copyright infringement claims, please include detailed information about the allegedly infringing content to help us process your request efficiently.</p>
        </div>

        <div class="acceptance-badge">
            <i class="fas fa-moon"></i>
            <p>By continuing to use LunarMovie, you acknowledge that you have read, understood, and agreed to these Terms of Service.</p>
            <p style="margin-top: 0.5rem; font-size: 0.75rem;">© 2026 LunarMovie — Stream responsibly. Respect creators. Enjoy free entertainment.</p>
        </div>
    </div>
</main>

<script>
    // Theme Toggle functionality (matching reference design)
    const themeToggle = document.getElementById('themeToggle');
    if(themeToggle) {
        themeToggle.addEventListener('click', () => { 
            document.body.classList.toggle('light-theme'); 
            const icon = themeToggle.querySelector('i'); 
            if(document.body.classList.contains('light-theme')) { 
                icon.className = 'fas fa-sun'; 
                themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light'; 
            } else { 
                icon.className = 'fas fa-moon'; 
                themeToggle.innerHTML = '<i class="fas fa-moon"></i> Moonlight'; 
            } 
        });
    }
    
    // Optional: Check for saved theme preference
    const savedTheme = localStorage.getItem('lunarmovie-theme');
    if(savedTheme === 'light') {
        document.body.classList.add('light-theme');
        if(themeToggle) {
            themeToggle.innerHTML = '<i class="fas fa-sun"></i> Lunar Light';
        }
    }
    
    // Save theme preference when toggled
    if(themeToggle) {
        const observer = new MutationObserver(() => {
            if(document.body.classList.contains('light-theme')) {
                localStorage.setItem('lunarmovie-theme', 'light');
            } else {
                localStorage.setItem('lunarmovie-theme', 'dark');
            }
        });
        observer.observe(document.body, { attributes: true, attributeFilter: ['class'] });
    }
    
    // Simple toast function (for any future interactions, not actively used on this page but kept for consistency)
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
    
    // Optional: Add a subtle animation style if not already present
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
</script>
</body>
</html>