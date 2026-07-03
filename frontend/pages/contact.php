<?php
/**
 * File: contact.php
 * Location: frontend/pages/contact.php
 * Purpose: Interactive contact page featuring details, map embeds, and self-contained AJAX form processing.
 */

require_once dirname(dirname(dirname(__FILE__))) . '/backend/includes/functions.php';

// Self-contained AJAX handler for form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'contact') {
    header('Content-Type: application/json');
    init_secure_session();

    // Verify CSRF
    $csrfToken = $_POST[CSRF_KEY] ?? '';
    if (!verify_csrf_token($csrfToken)) {
        echo json_encode(['status' => 'error', 'message' => 'Security token verification failed.']);
        exit();
    }

    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $ip = get_client_ip();

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'Please complete all required fields.']);
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format.']);
        exit();
    }

    try {
        global $pdo;
        $stmt = $pdo->prepare("
            INSERT INTO contact_messages (name, email, subject, message, status, ip_address) 
            VALUES (?, ?, ?, ?, 'unread', ?)
        ");
        $success = $stmt->execute([$name, $email, $subject, $message, $ip]);

        if ($success) {
            // Log action in audit trail
            log_activity('contact_form_submission', 'Feedback submitted by ' . $email);
            echo json_encode(['status' => 'success', 'message' => 'Thank you! Your message has been received successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save message. Please try again later.']);
        }
    } catch (PDOException $e) {
        error_log("Contact message insertion failed: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'System database failure. Message could not be logged.']);
    }
    exit();
}

// Fetch general configuration details
$siteEmail = get_setting('site_email') ?: 'contact@assamreportslive.com';
$sitePhone = get_setting('site_phone') ?: '+91 98765 43210';
$siteAddress = get_setting('site_address') ?: 'Guwahati, Assam, India';
$fbUrl = get_setting('facebook_url');
$twUrl = get_setting('twitter_url');
$igUrl = get_setting('instagram_url');
$ytUrl = get_setting('youtube_url');

$pageTitle = 'Contact Us';
require_once dirname(dirname(__FILE__)) . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- Title Section -->
    <div class="mb-8 text-center sm:text-left">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">Contact Our Desk</h1>
        <p class="text-xs text-slate-450 dark:text-slate-400 mt-1">Get in touch with our editorial board or report breaking stories.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        <!-- Contact Coordinate column -->
        <div class="space-y-6 lg:col-span-1">
            <div class="bg-slate-50 dark:bg-slate-950 p-6 border border-slate-200 dark:border-slate-800 rounded-2xl space-y-6">
                
                <h3 class="font-bold text-sm text-slate-800 dark:text-slate-200 border-b dark:border-slate-850 pb-3">Editorial Office</h3>
                
                <ul class="space-y-4 text-xs">
                    <!-- Address -->
                    <li class="flex items-start gap-3">
                        <div class="p-2.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500 shrink-0">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <div>
                            <p class="font-bold text-slate-700 dark:text-slate-300">Office Location</p>
                            <p class="text-slate-500 mt-0.5 leading-relaxed"><?php echo esc($siteAddress); ?></p>
                        </div>
                    </li>
                    <!-- Phone -->
                    <li class="flex items-start gap-3">
                        <div class="p-2.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500 shrink-0">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div>
                            <p class="font-bold text-slate-700 dark:text-slate-300">Phone Contacts</p>
                            <p class="text-slate-500 mt-0.5"><?php echo esc($sitePhone); ?></p>
                        </div>
                    </li>
                    <!-- Email -->
                    <li class="flex items-start gap-3">
                        <div class="p-2.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500 shrink-0">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div>
                            <p class="font-bold text-slate-700 dark:text-slate-300">Email Enquiries</p>
                            <p class="text-slate-500 mt-0.5"><?php echo esc($siteEmail); ?></p>
                        </div>
                    </li>
                </ul>

                <!-- Social links widget -->
                <div class="border-t border-slate-200 dark:border-slate-850 pt-6">
                    <p class="text-[10px] font-bold uppercase text-slate-400 mb-3">Connect Socially</p>
                    <div class="flex items-center gap-3 text-sm">
                        <?php if ($fbUrl): ?><a href="<?php echo esc($fbUrl); ?>" target="_blank" class="p-2.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 dark:border-slate-850 dark:bg-slate-900 dark:hover:bg-slate-800 text-indigo-600 transition-colors"><i class="fa-brands fa-facebook-f"></i></a><?php endif; ?>
                        <?php if ($twUrl): ?><a href="<?php echo esc($twUrl); ?>" target="_blank" class="p-2.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 dark:border-slate-850 dark:bg-slate-900 dark:hover:bg-slate-800 text-indigo-500 transition-colors"><i class="fa-brands fa-twitter"></i></a><?php endif; ?>
                        <?php if ($igUrl): ?><a href="<?php echo esc($igUrl); ?>" target="_blank" class="p-2.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 dark:border-slate-850 dark:bg-slate-900 dark:hover:bg-slate-800 text-rose-500 transition-colors"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
                        <?php if ($ytUrl): ?><a href="<?php echo esc($ytUrl); ?>" target="_blank" class="p-2.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 dark:border-slate-850 dark:bg-slate-900 dark:hover:bg-slate-800 text-red-500 transition-colors"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Form column (span 2) -->
        <div class="lg:col-span-2">
            <div class="bg-white border border-slate-200 dark:border-slate-800 dark:bg-slate-950/20 p-6 sm:p-8 rounded-2xl shadow-sm space-y-6">
                
                <h3 class="font-bold text-sm text-slate-800 dark:text-slate-200">Send an Enquiry</h3>
                
                <form id="contactForm" class="space-y-4">
                    <!-- Action and CSRF -->
                    <input type="hidden" name="action" value="contact">
                    <?php echo csrf_field(); ?>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Your Name *</label>
                            <input type="text" name="name" required 
                                class="w-full px-3 py-2.5 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Email Address *</label>
                            <input type="email" name="email" required 
                                class="w-full px-3 py-2.5 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Subject *</label>
                        <input type="text" name="subject" required 
                            class="w-full px-3 py-2.5 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Message *</label>
                        <textarea name="message" rows="5" required 
                            class="w-full px-3 py-2.5 text-xs border border-slate-300 dark:border-slate-800 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-indigo-500"></textarea>
                    </div>

                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg transition-colors cursor-pointer flex items-center gap-2">
                        <span>Send Message</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Google Map visual Embed (Styled container placeholder as standard) -->
    <section class="mb-6">
        <h3 class="font-bold text-sm mb-4 text-slate-800 dark:text-slate-200">Find Our Office</h3>
        <div class="h-80 w-full rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-sm bg-slate-100 dark:bg-slate-950 flex items-center justify-center relative">
            <!-- Dynamic map embed simulator using visually structured SVG/text context -->
            <i class="fa-solid fa-map-location-dot text-5xl text-indigo-500/20 absolute"></i>
            <iframe class="w-full h-full border-none opacity-80 dark:opacity-60" 
                src="https://maps.google.com/maps?q=Guwahati,Assam,India&t=&z=13&ie=UTF8&iwloc=&output=embed">
            </iframe>
        </div>
    </section>
</div>

<!-- AJAX Submission JavaScript Handler -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const contactForm = document.getElementById('contactForm');
        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(contactForm);
                const params = new URLSearchParams(formData);

                fetch('<?php echo BASE_URL; ?>/contact', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params.toString()
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        showToast(data.message, 'success');
                        contactForm.reset();
                    } else {
                        showToast(data.message || 'Submission failed.', 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    showToast('Failed to submit message due to connection issues.', 'error');
                });
            });
        }
    });
</script>

<?php require_once dirname(dirname(__FILE__)) . '/includes/footer.php'; ?>
