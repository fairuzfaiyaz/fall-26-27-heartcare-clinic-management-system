<?php
/* home.php - public home page. Uses $doctors, $departments and $book_page. */
$page_title = "HeartCare Clinic | Your Heart, Our Priority";
$body_class = "home";
require __DIR__ . "/../partials/public-head.php";
?>
<header class="site-header" id="top">
    <div class="container header__container">
        <a class="site-logo" href="index.php" aria-label="HeartCare home page">
            <img class="site-logo__image" src="images/heartcare-logo.png" alt="" width="44" height="44">
            <span class="site-logo__text">HeartCare</span>
        </a>

        <nav class="main-nav" id="main-navigation" aria-label="Main navigation">
            <a class="main-nav__link" href="#home">Home</a>
            <a class="main-nav__link" href="#about">About</a>
            <a class="main-nav__link" href="#services">Services</a>
            <a class="main-nav__link" href="#doctors">Our Doctors</a>
            <a class="main-nav__link" href="#contact">Contact</a>
            <?php if (is_signed_in()) { ?>
                <a class="main-nav__link main-nav__link--register" href="<?php echo esc(page_url(role_home($_SESSION["role"]))); ?>">My Dashboard</a>
            <?php } else { ?>
                <a class="main-nav__link main-nav__link--login" href="index.php?page=login">Login</a>
                <a class="main-nav__link main-nav__link--register" href="index.php?page=register">Register</a>
            <?php } ?>
        </nav>

        <button class="menu-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false"
                aria-controls="main-navigation" data-menu-toggle>Menu</button>
    </div>
</header>

<main>
    <!-- Hero -->
    <section class="hero section" id="home">
        <div class="container hero__container">
            <div class="hero__content">
                <p class="section-label">Welcome to HeartCare Clinic</p>
                <h1 class="hero__title">Your Heart Deserves the Best Care</h1>
                <p class="hero__description">
                    Compassionate care, experienced heart-care professionals, and a smoother
                    clinic experience, all in one place.
                </p>
                <div class="hero__actions">
                    <a class="button button--primary" href="index.php?page=register">Create Patient Account</a>
                    <a class="button button--secondary" href="<?php echo esc(page_url($book_page)); ?>">Book an Appointment</a>
                </div>
                <ul class="hero__highlights">
                    <li>Experienced Doctors</li>
                    <li>Connected Care</li>
                    <li>Patient-Focused Service</li>
                </ul>
            </div>
            <div class="hero__media">
                <img class="hero__image" src="images/heartcare-hero.jpg" alt="Cardiologist speaking with a patient">
            </div>
        </div>
    </section>

    <!-- Highlights -->
    <section class="highlights section" aria-label="HeartCare highlights">
        <div class="container highlights__grid">
            <article class="highlight-card">
                <h2 class="highlight-card__title">Expert Care</h2>
                <p><?php echo count($doctors); ?>+ specialists across <?php echo count($departments); ?> departments.</p>
            </article>
            <article class="highlight-card">
                <h2 class="highlight-card__title">Easy Booking</h2>
                <p>Pick a doctor, a date and a free time slot in under a minute.</p>
            </article>
            <article class="highlight-card">
                <h2 class="highlight-card__title">Connected Records</h2>
                <p>Appointments, prescriptions, lab reports and invoices in one portal.</p>
            </article>
        </div>
    </section>

    <!-- About -->
    <section class="about section" id="about">
        <div class="container about__container">
            <div class="about__media">
                <img class="about__image" src="images/heartcare-about-clinic.jpg" alt="Welcoming and modern clinic interior" loading="lazy">
            </div>
            <div class="about__content">
                <p class="section-label">About HeartCare</p>
                <h2 class="section-title">Healthcare Made More Connected</h2>
                <p>
                    HeartCare organises the whole patient journey, from booking an appointment to
                    consultation notes, laboratory reports and invoices.
                </p>
                <p>
                    Patients, doctors, laboratory technicians and administrators each have their own
                    area, and all of them work on the same records.
                </p>
                <ul class="about__list">
                    <li>Convenient appointment management</li>
                    <li>Organised consultation and laboratory records</li>
                    <li>Patient access to reports and billing information</li>
                </ul>
                <a class="text-link" href="#services">Explore our services</a>
            </div>
        </div>
    </section>

    <!-- Services -->
    <section class="services section" id="services">
        <div class="container">
            <div class="section-heading">
                <p class="section-label">What We Offer</p>
                <h2 class="section-title">Our Healthcare Services</h2>
                <p>Supporting your care journey with organised clinic services.</p>
            </div>
            <div class="services__grid">
                <?php
                $services = [
                    ["service-cardiology.jpg", "Cardiology Consultation", "Book a consultation with a heart specialist and keep every visit organised."],
                    ["service-heart-checkup.jpg", "Heart Health Check-ups", "Record your blood pressure, glucose and weight, and review them with your doctor."],
                    ["service-laboratory.jpg", "Laboratory Investigations", "Tests your doctor orders go straight to the lab, and results come back to your portal."],
                    ["service-preventive-care.jpg", "Preventive Care Support", "Screening and lifestyle guidance to keep your heart healthy."],
                    ["service-prescription.jpg", "Prescriptions and Follow-ups", "Read and print every prescription and follow-up date from your account."],
                    ["service-billing.jpg", "Invoices and Reports", "See what you owe, pay online and print your receipts."],
                ];
                foreach ($services as $service) { ?>
                    <article class="service-card">
                        <img class="service-card__image" src="images/<?php echo esc($service[0]); ?>" alt="" loading="lazy">
                        <div class="service-card__content">
                            <h3 class="service-card__title"><?php echo esc($service[1]); ?></h3>
                            <p><?php echo esc($service[2]); ?></p>
                            <a class="text-link" href="index.php?page=register">Get started</a>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </div>
    </section>

    <!-- Doctors (from the database) -->
    <section class="doctors section" id="doctors">
        <div class="container">
            <div class="section-heading">
                <p class="section-label">Meet Our Team</p>
                <h2 class="section-title">Our Healthcare Professionals</h2>
                <p>Specialists you can book directly from the patient portal.</p>
            </div>
            <div class="doctors__grid">
                <?php foreach ($doctors as $doctor) { ?>
                    <article class="doctor-card">
                        <?php if ($doctor["photo"]) { ?>
                            <img class="doctor-card__image" src="images/<?php echo esc($doctor["photo"]); ?>" alt="Portrait of <?php echo esc($doctor["full_name"]); ?>" loading="lazy">
                        <?php } else { ?>
                            <div class="doctor-card__initials" aria-hidden="true"><?php echo esc(initials($doctor["full_name"])); ?></div>
                        <?php } ?>
                        <div class="doctor-card__content">
                            <h3 class="doctor-card__name"><?php echo esc($doctor["full_name"]); ?></h3>
                            <p class="doctor-card__role"><?php echo esc($doctor["specialization"]); ?></p>
                            <p class="doctor-card__department"><?php echo esc($doctor["department"]); ?></p>
                            <p class="doctor-card__fee">Consultation fee: <?php echo money($doctor["consultation_fee"]); ?></p>
                            <a class="button button--secondary" href="<?php echo esc(page_url($book_page, $book_page === "login" ? [] : ["doctor" => $doctor["doctor_id"]])); ?>">Request Appointment</a>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section class="how-it-works section" id="how-it-works">
        <div class="container">
            <div class="section-heading">
                <p class="section-label">Getting Started</p>
                <h2 class="section-title">Your Care Journey in Four Steps</h2>
            </div>
            <ol class="steps__list">
                <li class="step-card"><span class="step-card__number">01</span><h3 class="step-card__title">Register</h3><p>Create your patient account.</p></li>
                <li class="step-card"><span class="step-card__number">02</span><h3 class="step-card__title">Book</h3><p>Select a doctor and a free appointment slot.</p></li>
                <li class="step-card"><span class="step-card__number">03</span><h3 class="step-card__title">Consult</h3><p>Attend your appointment and follow your doctor's guidance.</p></li>
                <li class="step-card"><span class="step-card__number">04</span><h3 class="step-card__title">Review</h3><p>See your prescriptions, lab reports and invoices in your portal.</p></li>
            </ol>
            <div class="section-actions">
                <a class="button button--primary" href="index.php?page=register">Create Your Account</a>
            </div>
        </div>
    </section>

    <!-- Call to action -->
    <section class="cta section" id="get-started">
        <div class="container cta__content">
            <h2 class="cta__title">Take the Next Step in Your Care Journey</h2>
            <p>Create an account to manage appointments and access your patient portal.</p>
            <div class="cta__actions">
                <a class="button button--primary" href="index.php?page=register">Register as a Patient</a>
                <a class="button button--secondary" href="index.php?page=login">Sign In</a>
            </div>
        </div>
    </section>

    <!-- Contact -->
    <section class="contact section" id="contact">
        <div class="container contact__container">
            <div class="contact__content">
                <p class="section-label">Contact HeartCare</p>
                <h2 class="section-title">We Are Here to Help</h2>
                <p>Call or email the front desk for appointments, reports or billing questions.</p>
                <address class="contact__details">
                    <p><strong>Address:</strong> House 24, Road 7, Dhanmondi, Dhaka 1205</p>
                    <p><strong>Phone:</strong> <a href="tel:+8801711000001">+880 1711-000001</a></p>
                    <p><strong>Email:</strong> <a href="mailto:info@heartcare.com">info@heartcare.com</a></p>
                    <p><strong>Hours:</strong> Saturday to Thursday, 9:00 AM to 8:00 PM</p>
                </address>
            </div>
            <div class="contact__media">
                <img class="contact__image" src="images/heartcare-contact.jpg" alt="Clinic reception area" loading="lazy">
            </div>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="container footer__container">
        <div class="footer__brand">
            <h2 class="footer__title">HeartCare Clinic</h2>
            <p>Your heart, our priority.</p>
            <p>A clinic management system developed as a CSC 3215 Web Technologies project.</p>
        </div>
        <nav class="footer-nav" aria-label="Footer navigation">
            <h3 class="footer-nav__title">Quick Links</h3>
            <a class="footer-nav__link" href="#about">About</a>
            <a class="footer-nav__link" href="#services">Services</a>
            <a class="footer-nav__link" href="#doctors">Our Doctors</a>
            <a class="footer-nav__link" href="index.php?page=login">Login</a>
            <a class="footer-nav__link" href="index.php?page=register">Register</a>
        </nav>
        <nav class="footer-nav" aria-label="Departments">
            <h3 class="footer-nav__title">Departments</h3>
            <?php foreach ($departments as $department) { ?>
                <span class="footer-nav__link"><?php echo esc($department["name"]); ?></span>
            <?php } ?>
        </nav>
    </div>
    <div class="footer__bottom">
        <p>&copy; <?php echo date("Y"); ?> HeartCare Clinic Management System. Academic project.</p>
        <a class="back-to-top" href="#top">Back to top</a>
    </div>
</footer>

<script src="js/app.js"></script>
</body>
</html>
