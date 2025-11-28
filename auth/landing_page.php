<?php
declare(strict_types=1);

/**
 * Improved landing page PHP
 * - Uses cURL with timeouts and user-agent for reliable HTTP requests
 * - Caches API responses to temp files to avoid rate limits and speed up page loads
 * - Better error handling and logging
 * - Sanitizes output with htmlspecialchars
 * - Adds RTL + language attributes for Arabic verse and aria-live for screen readers
 *
 * Note: This file focuses on backend improvements only. I'll wait for your CSS request next.
 */

/* Configuration */
$arabic_api = "https://api.alquran.cloud/v1/ayah/random/quran-uthmani";
$english_api = "https://api.alquran.cloud/v1/ayah/random/en.asad";

$cache_ttl = 6 * 60 * 60; // cache for 6 hours
$cache_dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ncmf_verse_cache';
if (!is_dir($cache_dir)) {
    @mkdir($cache_dir, 0755, true);
}

$default_verse = "Unable to load verse today.";

/**
 * Fetch URL with caching and cURL
 *
 * @param string $url
 * @param string $cache_id
 * @param int $ttl
 * @return array|null Decoded JSON associative array or null on failure
 */
function fetch_json_with_cache(string $url, string $cache_id, int $ttl, string $cache_dir): ?array
{
    $cache_file = $cache_dir . DIRECTORY_SEPARATOR . preg_replace('/[^a-z0-9_\-\.]/i', '_', $cache_id) . '.json';

    // Use cache if fresh
    if (is_readable($cache_file) && (time() - @filemtime($cache_file) < $ttl)) {
        $raw = @file_get_contents($cache_file);
        if ($raw !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            // if cached data corrupted, fall through to refresh
        }
    }

    // cURL fetch
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'NCMF-Landing/1.0 (+https://ncmf.gov.ph)',
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err = curl_error($ch);
    curl_close($ch);

    if ($response === false || $http_code < 200 || $http_code >= 300) {
        error_log("fetch_json_with_cache: failed to fetch {$url} (http={$http_code}) curl_err={$curl_err}");
        return null;
    }

    // Save to cache (best-effort)
    @file_put_contents($cache_file, $response, LOCK_EX);

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

/**
 * Build a display-ready verse string from API response structure
 *
 * @param array|null $apiData
 * @return string
 */
function build_verse_text(?array $apiData): string
{
    if (!is_array($apiData) || empty($apiData['data']) || empty($apiData['data']['text'])) {
        return '';
    }

    $d = $apiData['data'];

    // Some providers include surah name and numberInSurah
    $text = trim($d['text'] ?? '');
    $surah = $d['surah']['name'] ?? ($d['surah'] ?? '');
    $num = $d['numberInSurah'] ?? ($d['number'] ?? null);

    if ($num !== null && $surah) {
        return $text . " (" . $surah . ":" . $num . ")";
    }

    if ($surah) {
        return $text . " (" . $surah . ")";
    }

    return $text;
}

/* Fetch Arabic verse */
$data_ar = fetch_json_with_cache($arabic_api, 'arabic_ayah', $cache_ttl, $cache_dir);
$verse_ar_raw = build_verse_text($data_ar);

/* Fetch English verse */
$data_en = fetch_json_with_cache($english_api, 'english_ayah', $cache_ttl, $cache_dir);
$verse_en_raw = build_verse_text($data_en);

/* Final prepared strings (HTML-escaped) */
$verse_ar = $verse_ar_raw !== '' ? $verse_ar_raw : $default_verse;
$verse_en = $verse_en_raw !== '' ? $verse_en_raw : $default_verse;

/* Escape for safe output in HTML */
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NCMF X - National Commission on Muslim Filipinos Region X</title>
    <meta name="description" content="NCMF Region X — Serving communities, promoting understanding, and advocating for Muslim Filipinos across Region X.">
    <link rel="stylesheet" href="landing_style.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar" role="navigation" aria-label="Main navigation">
        <a href="#home" class="nav-logo-link">
            <img src="NCMF_logo.png" alt="NCMF Logo" class="nav-logo">
        </a>
        <div class="nav-container">
            <ul class="nav-menu" role="menubar">
                <li role="none"><a role="menuitem" href="#home" class="nav-link active">Home</a></li>
                <li role="none"><a role="menuitem" href="#about" class="nav-link">About</a></li>
                <li role="none"><a role="menuitem" href="#services" class="nav-link">Services</a></li>
                <li role="none"><a role="menuitem" href="#contact" class="nav-link">Contact</a></li>
            </ul>

            <!-- Hamburger is a button for accessibility; JS should toggle aria-expanded and .active -->
            <button class="hamburger" aria-label="Open menu" aria-expanded="false" type="button">
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
            </button>
        </div>

        <a role="menuitem" href="/Login_Signup/auth/index.php" class="nav-link btn-login">Login</a>
    </nav>

    <!-- Hero Section -->
    <main id="main">
    <section id="home" class="hero" aria-label="Hero">
        <div class="hero-overlay" aria-hidden="true"></div>
        <div class="hero-content">
            <div class="hero-text">
                <h1 class="hero-title">
                    <span class="word">NCMF X</span>
                </h1>
                <p class="hero-subtitle" id="typewriter">National Commission on Muslims Filipinos - Region X</p>
                <p class="hero-description">Serving communities, promoting understanding, and advocating for Muslim Filipinos across Region X.</p>
                <div class="cta-buttons">
                    <a href="#about" class="btn btn-primary">Learn More</a>
                    <a href="#contact" class="btn btn-secondary">Get in touch</a>
                </div>
                <div>
                    <span class="verse">Verse of the Day:</span>
                </div>
                <!-- Verse container: aria-live so screen readers announce updates if content changes -->
                <div class="verse-container" role="region" aria-label="Verse of the Day" aria-live="polite">
                    <!-- Arabic: mark as Arabic and use RTL direction -->
                    <p class="verse-arabic" lang="ar" dir="rtl">"<?php echo e($verse_ar); ?>"</p>
                    <p class="verse-english" lang="en">"<?php echo e($verse_en); ?>"</p>
                </div>
            </div>
        </div>

        <a href="#about" class="scroll-indicator" aria-hidden="true">
            <span></span>
            <small>scroll</small>
        </a>
    </section>
    </main>

    <!-- About Section -->
    <section id="about" class="about">
        <h2 class="section-title">About</h2>
        <div class="about-content">
            <div class="about-card">
                <div class="card-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"></path>
                        <path d="M12 6v6l4.25 2.5"></path>
                    </svg>
                </div>
                <h3>Our Mission</h3>
                <p>Empower Muslim Filipinos through advocacy, policy development, and community engagement programs.</p>
            </div>

            <div class="about-card">
                <div class="card-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path d="M12 2L2 7v10c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-10-5z"></path>
                    </svg>
                </div>
                <h3>Our Vision</h3>
                <p>A harmonious and inclusive Philippines where Muslim Filipinos thrive with dignity and equal opportunity.</p>
            </div>

            <div class="about-card">
                <div class="card-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M12 6v6l4 2"></path>
                    </svg>
                </div>
                <h3>Our Values</h3>
                <p>Integrity, inclusivity, excellence, and respect for cultural and religious diversity guide our work.</p>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="services">
        <h2 class="section-title">Our Services</h2>
        <div class="services-grid">
            <div class="service-item">
                <div class="service-number">01</div>
                <h3>Policy Advocacy</h3>
                <p>Develop and implement policies that promote the welfare and rights of Muslim Filipinos.</p>
                <span class="service-icon" aria-hidden="true">📋</span>
            </div>

            <div class="service-item">
                <div class="service-number">02</div>
                <h3>Community Programs</h3>
                <p>Engage in grassroots initiatives that strengthen community bonds and social cohesion.</p>
                <span class="service-icon" aria-hidden="true">👥</span>
            </div>

            <div class="service-item">
                <div class="service-number">03</div>
                <h3>Education Support</h3>
                <p>Provide scholarships and educational programs to empower Muslim youth.</p>
                <span class="service-icon" aria-hidden="true">📚</span>
            </div>

            <div class="service-item">
                <div class="service-number">04</div>
                <h3>Legal Assistance</h3>
                <p>Offer legal guidance and support for cases involving Muslim Filipino rights.</p>
                <span class="service-icon" aria-hidden="true">⚖️</span>
            </div>

            <div class="service-item">
                <div class="service-number">05</div>
                <h3>Cultural Programs</h3>
                <p>Promote and preserve Islamic culture, heritage, and traditions in Region X.</p>
                <span class="service-icon" aria-hidden="true">🎭</span>
            </div>

            <div class="service-item">
                <div class="service-number">06</div>
                <h3>Interfaith Dialogue</h3>
                <p>Facilitate dialogue and cooperation among different faith communities.</p>
                <span class="service-icon" aria-hidden="true">🤝</span>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats" aria-label="Statistics">
        <div class="stat-item">
            <div class="stat-number" data-target="50000">0</div>
            <p>Community Members</p>
        </div>
        <div class="stat-item">
            <div class="stat-number" data-target="150">0</div>
            <p>Programs Launched</p>
        </div>
        <div class="stat-item">
            <div class="stat-number" data-target="5000">0</div>
            <p>Beneficiaries Served</p>
        </div>
        <div class="stat-item">
            <div class="stat-number" data-target="25">0</div>
            <p>Years of Service</p>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact">
        <h2 class="section-title">Get In Touch</h2>
        <div class="contact-content">
            <form class="contact-form" action="#" method="post" novalidate>
                <label class="sr-only" for="contact-name">Your Name</label>
                <input id="contact-name" type="text" name="name" placeholder="Your Name" required>

                <label class="sr-only" for="contact-email">Your Email</label>
                <input id="contact-email" type="email" name="email" placeholder="Your Email" required>

                <label class="sr-only" for="contact-message">Your Message</label>
                <textarea id="contact-message" name="message" placeholder="Your Message" rows="5" required></textarea>

                <button type="submit" class="btn btn-primary">Send Message</button>
            </form>

            <div class="contact-info" aria-hidden="false">
                <div class="info-item">
                    <h3>📍 Location</h3>
                    <p>
                        <a href="https://www.google.com/maps/place/PhilPlans/@8.4776596,124.645346,1014m/data=!3m2!1e3!4b1!4m6!3m5!1s0x32fff2d0c6c461b9:0xd16769dad99ad387!8m2!3d8.4776543!4d124.6479209!16s%2Fg%2F1pzsmcl09?entry=ttu&g_ep=EgoyMDI1MTExNi4wIKXMDSoASAFQAw%3D%3D" target="_blank" rel="noopener noreferrer">
                            Mezzanine Flr., PFIC Bldg., Jr Borja-Aguinaldo Sts., Brgy. 32
                        </a>
                    </p>
                </div>
                <div class="info-item">
                    <h3>📞 Phone</h3>
                    <p>+63 967 344 5633</p>
                </div>
                <div class="info-item">
                    <h3>✉️ Email</h3>
                    <p>
                        <a href="https://ncmf.gov.ph/" target="_blank" rel="noopener noreferrer">
                            NCMF Official Website
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" role="contentinfo">
        <div class="footer-content">
            <p>&copy; <?php echo date('Y'); ?> NCMF X - National Commission on Muslim Filipinos Region X. All rights reserved.</p>
            <div class="social-links" aria-hidden="true">
                <a href="https://www.facebook.com/ncmfregion10/" class="social-icon" target="_blank" rel="noopener noreferrer">f</a>
            </div>
        </div>
    </footer>
    <div class="blurry-bottom-bar"></div>

    <script src="landing_script.js" defer></script>
</body>
</html>