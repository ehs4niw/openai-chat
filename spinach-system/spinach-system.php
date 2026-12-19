<?php
/**
 * Plugin Name: سامانه اسپیناچ
 * Description: پیشخوان‌ها و مدیریت دسترسی آکادمی اسپیناچ
 * Version: 2.27.0
 * Requires PHP: 7.4
 */
defined('ABSPATH') || exit;
require_once __DIR__ . '/shop-facets.php';
require_once __DIR__ . '/study.php';
require_once __DIR__ . '/planner.php';
require_once __DIR__ . '/education.php';
require_once __DIR__ . '/student.php';
require_once __DIR__ . '/workspace.php';
require_once __DIR__ . '/personal-quiz.php';
require_once __DIR__ . '/workspace-records.php';
require_once __DIR__ . '/management.php';
require_once __DIR__ . '/admin-workspace.php';
require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/resource-save.php';
require_once __DIR__ . '/online-classes.php';
require_once __DIR__ . '/advisor.php';
require_once __DIR__ . '/consultation.php';
require_once __DIR__ . '/feedback.php';
require_once __DIR__ . '/private-pdf.php';
require_once __DIR__ . '/library-v242.php';
require_once __DIR__ . '/library-v243.php';
require_once __DIR__ . '/experiences-v242.php';
require_once __DIR__ . '/lesson-schedule.php';
require_once __DIR__ . '/studiare-bridge.php';
require_once __DIR__ . '/commerce-244.php';

function spinach_system_public_view($view) {
    if (!in_array($view, ['mock-exams', 'counseling', 'booking', 'live', 'exam-center'], true)) {
        return;
    }
    ?>
    <main class="sn-frame sn-content sn-workspace-main">
        <?php if ($view === 'mock-exams') : ?>
            <header class="sn-public-exam-hero"><h1><?php spinach_system_admin_icon('clipboard'); ?> آزمون‌های شبیه‌ساز کنکور</h1><p>آزمون‌های سال‌های گذشته، دفترچهٔ سؤال و پاسخ‌نامه</p></header>
            <?php require __DIR__ . '/public-exam-archive.php'; ?>
        <?php elseif ($view === 'live') : ?>
            <h1>برنامهٔ کلاس‌های آنلاین</h1>
            <section class="sn-card">
                <?php $schedule = get_option('spinach_weekly_schedule', []); ?>
                <?php if (!$schedule) : ?><p>هنوز برنامه‌ای برای کلاس‌ها ثبت نشده است.</p><?php endif; ?>
                <ul><?php foreach ($schedule as [$day, $subject, $hours]) : ?>
                    <li><?php echo esc_html(implode(' · ', [$day, $subject, $hours])); ?></li>
                <?php endforeach; ?></ul>
            </section>
        <?php elseif ($view === 'exam-center') : ?>
            <?php require __DIR__ . '/exam-center-view.php'; ?>
        <?php elseif ($view === 'booking') : require __DIR__ . '/booking-view.php'; ?>
        <?php else : ?>
            <?php require __DIR__ . '/public-advisors.php'; ?>
        <?php endif; ?>
    </main>
    <?php
}

function spinach_system_roles() {
    return [
        'spinach_student' => 'دانش‌آموز اسپیناچ',
        'spinach_parent' => 'والد اسپیناچ',
        'spinach_advisor' => 'مشاور اسپیناچ',
    ];
}

register_activation_hook(__FILE__, function () {
    foreach (spinach_system_roles() as $role => $label) {
        add_role($role, $label, ['read' => true]);
    }
});

function spinach_system_panel_url($tab = 'dashboard') {
    if (get_option('permalink_structure')) {
        $base = home_url('/dashboard/');
        return $tab === 'dashboard' ? $base : add_query_arg('sn_tab', $tab, $base);
    }
    return add_query_arg(['spinach_panel' => '1', 'sn_tab' => $tab], home_url('/'));
}

function spinach_system_tab() {
    $tab = isset($_GET['sn_tab']) && is_string($_GET['sn_tab']) ? wp_unslash($_GET['sn_tab']) : '';
    return isset(spinach_system_workspace_tabs()[$tab]) ? $tab : 'dashboard';
}

function spinach_system_login_url($tab = 'dashboard') {
    return add_query_arg(['spinach_signin' => '1', 'sn_tab' => $tab], home_url('/'));
}

function spinach_system_panel() {
    if (current_user_can('manage_options')) {
        return 'admin';
    }
    $roles = wp_get_current_user()->roles;
    foreach (['teacher', 'advisor', 'parent', 'student'] as $panel) {
        if (in_array('spinach_' . $panel, $roles, true)) {
            return $panel;
        }
    }
    return '';
}

add_filter('spinach_login_url', function () {
    return is_user_logged_in() ? spinach_system_panel_url() : spinach_system_login_url();
});

add_action('template_redirect', function () {
    $course_query = spinach_system_tab() === 'learning' && isset($_GET['course']) && is_scalar($_GET['course'])
        ? ['course' => absint($_GET['course'])] : [];
    if(spinach_system_tab()==='library'&&!empty($_GET['sn_claim']))$course_query['sn_claim']=absint($_GET['sn_claim']);
    if (isset($_GET['spinach_signin']) && $_GET['spinach_signin'] === '1') {
        nocache_headers();
        if (is_user_logged_in()) {
            wp_safe_redirect(add_query_arg($course_query, spinach_system_panel_url(spinach_system_tab())));
            exit;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (($_GET['sn_auth'] ?? '') === 'register') {
                check_admin_referer('spinach_register_' . spinach_system_tab());
                $login = isset($_POST['log']) && is_string($_POST['log']) ? wp_unslash($_POST['log']) : '';
                $email = isset($_POST['email']) && is_string($_POST['email']) ? trim(wp_unslash($_POST['email'])) : '';
                $student_role = static function () { return 'spinach_student'; };
                add_filter('pre_option_default_role', $student_role);
                try {
                    $result = register_new_user($login, $email);
                } finally {
                    remove_filter('pre_option_default_role', $student_role);
                }
                if (!is_wp_error($result)) {
                    wp_safe_redirect(add_query_arg($course_query + ['sn_auth' => 'registered'], spinach_system_login_url(spinach_system_tab())), 303);
                    exit;
                }
                $GLOBALS['spinach_registration_error'] = $result;
                return;
            }
            check_admin_referer('spinach_signin_' . spinach_system_tab());
            $login = isset($_POST['log']) && is_string($_POST['log']) ? wp_unslash($_POST['log']) : '';
            $password = isset($_POST['pwd']) && is_string($_POST['pwd']) ? wp_unslash($_POST['pwd']) : '';
            $user = wp_signon(['user_login' => $login, 'user_password' => $password, 'remember' => !empty($_POST['rememberme'])], is_ssl());
            if (!is_wp_error($user)) {
                wp_safe_redirect(add_query_arg($course_query, spinach_system_panel_url(spinach_system_tab())), 303);
                exit;
            }
            $GLOBALS['spinach_signin_failed'] = true;
        }
        return;
    }
    if (isset($_GET['spinach_panel']) && $_GET['spinach_panel'] === '1') {
        nocache_headers();
        if (!is_user_logged_in()) {
            wp_safe_redirect(add_query_arg($course_query, spinach_system_login_url(spinach_system_tab())));
            exit;
        }
        $tab = spinach_system_tab();
        if ($tab === 'live' && spinach_system_panel() === 'admin') { wp_safe_redirect(spinach_system_panel_url('manage-classes')); exit; }
        if ($tab === 'dashboard' && spinach_system_panel() === 'teacher') { wp_safe_redirect(spinach_system_panel_url('live')); exit; }
        if ($tab === 'learning' && spinach_system_panel() !== 'student') {
            $course = !empty($course_query['course']) && function_exists('wc_get_product')
                ? wc_get_product($course_query['course']) : null;
            $destination = spinach_system_panel_url();
            if (spinach_system_panel() === 'admin' && $course && current_user_can('edit_post', $course->get_id())) {
                $destination = add_query_arg('edit', $course->get_id(), spinach_system_panel_url('manage-courses')) . '#sn-admin-editor';
            }
            wp_safe_redirect($destination);
            exit;
        }
        if ($tab !== 'dashboard' && !spinach_system_workspace_user($tab)) {
            wp_die('به این بخش دسترسی ندارید.', '', ['response' => 403]);
        }
        return;
    }
    if (!function_exists('sn_view') || !function_exists('sn_pages')) {
        return;
    }
    $view = sn_view();
    if ($view === 'live') { nocache_headers(); wp_safe_redirect(is_user_logged_in() ? spinach_system_panel_url(current_user_can('manage_options') ? 'manage-classes' : 'live') : spinach_system_login_url('live')); exit; }
    if (in_array($view, ['reader', 'mock-exams', 'counseling', 'booking', 'live', 'exam-center'], true)) {
        return;
    }
    $page = sn_pages()[$view] ?? null;
    $tool_tabs = [
        'planner' => 'study', 'study-plan' => 'plan', 'notebook' => 'notebook',
        'personal-builder' => 'builder', 'exam-builder' => 'builder',
        'exam-report' => 'reports', 'lesson' => 'learning',
        'exam-assignment' => 'assign', 'assignment-approved' => 'assign',
    ];
    if (empty($page['private']) && !isset($tool_tabs[$view])) {
        return;
    }
    $tab = $tool_tabs[$view] ?? 'dashboard';
    nocache_headers();
    if (!is_user_logged_in()) {
        wp_safe_redirect(spinach_system_login_url($tab));
        exit;
    }

    $owners = [
        'advisor' => ['advisor', 'advisor-requests', 'exam-assignment', 'assignment-approved', 'exam-builder'],
        'parent' => ['parent'],
        'student' => ['student', 'student-alt', 'student-third', 'exam-report', 'lesson', 'personal-builder', 'planner', 'notebook', 'reader', 'study-plan'],
    ];
    $panel = spinach_system_panel();
    if ($panel === 'admin' && $view === 'student') {
        wp_safe_redirect(spinach_system_panel_url());
        exit;
    }
    if (isset($tool_tabs[$view])) {
        if (!spinach_system_workspace_user($tab)) {
            wp_die('به این بخش دسترسی ندارید.', '', ['response' => 403]);
        }
        wp_safe_redirect(spinach_system_panel_url($tab));
        exit;
    }
    if ($panel === 'student' && in_array($view, ['student-alt','student-third'], true)) {
        wp_safe_redirect(add_query_arg('sn_dashboard_layout', $view, spinach_system_panel_url())); exit;
    }
    if ($panel === 'advisor' && $view === 'advisor-requests') {
        wp_safe_redirect(add_query_arg('sn_section','requests',spinach_system_panel_url())); exit;
    }
    if ($view === $panel) {
        wp_safe_redirect(spinach_system_panel_url());
        exit;
    }
    if ($panel !== 'admin' && !in_array($view, $owners[$panel] ?? [], true)) {
        wp_die('به این پنل دسترسی ندارید.', 'دسترسی محدود', ['response' => 403]);
    }
}, 1);

add_filter('template_include', function ($template) {
    if (isset($_GET['spinach_signin']) && $_GET['spinach_signin'] === '1') {
        return __DIR__ . '/signin.php';
    }
    if (($_GET['spinach_panel'] ?? '') !== '1') {
        return $template;
    }
    if ((spinach_system_panel() === 'advisor' && in_array(spinach_system_tab(), ['dashboard', 'advisor-overview'], true)) ||
        (spinach_system_panel() === 'admin' && spinach_system_tab() === 'advisor-overview')) {
        return __DIR__ . '/advisor-dashboard.php';
    }
    if (in_array(spinach_system_panel(), ['student','teacher'], true) || spinach_system_workspace_user(spinach_system_tab())) {
        return __DIR__ . '/student-dashboard.php';
    }
    return spinach_system_panel() === 'admin' && spinach_system_tab() === 'dashboard'
        ? __DIR__ . '/admin-dashboard.php'
        : __DIR__ . '/panel.php';
}, 100);

add_filter('show_admin_bar', function ($show) {
    return ($_GET['spinach_panel'] ?? '') === '1' && in_array(spinach_system_tab(), ['assign', 'builder', 'admin-builder'], true)
        ? false : $show;
});

add_action('wp_enqueue_scripts', function () {
    if (($_GET['spinach_panel'] ?? '') === '1' || (function_exists('sn_view') && sn_view() === 'booking')) {
        wp_enqueue_script('spinach-feedback', plugins_url('feedback.js', __FILE__), [], '2.12.1', true);
        wp_enqueue_style('spinach-feedback', plugins_url('feedback.css', __FILE__), [], '2.12.1');
        if (function_exists('sn_view') && sn_view() === 'booking') {
            wp_enqueue_script('spinach-booking', plugins_url('booking.js', __FILE__), [], '2.12.1', true);
        }
    }
    if (($_GET['spinach_signin'] ?? '') === '1') {
        wp_enqueue_style('spinach-panel-typography', plugins_url('typography.css', __FILE__), [], '2.27.0');
        wp_enqueue_style('spinach-signin', plugins_url('signin.css', __FILE__), ['spinach-panel-typography'], '2.27.0');
    } elseif (($_GET['spinach_panel'] ?? '') === '1') {
        wp_enqueue_style('spinach-panel-typography', plugins_url('typography.css', __FILE__), [], '2.27.0');
        wp_enqueue_style('spinach-system', plugins_url('panel.css', __FILE__), ['spinach-panel-typography'], '2.27.0');
        if (in_array(spinach_system_panel(), ['student', 'admin', 'advisor', 'parent', 'teacher'], true)) {
            wp_enqueue_style('spinach-student', plugins_url('student.css', __FILE__), ['spinach-system'], '2.27.0');
            wp_enqueue_style('spinach-advisor', plugins_url('advisor.css', __FILE__), ['spinach-student'], '2.27.0');
            wp_enqueue_style('spinach-workspace', plugins_url('workspace.css', __FILE__), ['spinach-student'], '2.27.0');
            wp_enqueue_script('sn-online-classes', plugins_url('online-classes.js', __FILE__), [], '2.27.0', true);
            wp_enqueue_style('spinach-reference-admin', plugins_url('reference-admin.css', __FILE__), ['spinach-workspace'], '2.27.0');
            if (spinach_system_panel() === 'admin') {
                wp_enqueue_style('spinach-workflow', plugins_url('workflow-editor.css', __FILE__), ['spinach-workspace'], '2.27.0');
                wp_enqueue_script('spinach-workflow', plugins_url('workflow-editor.js', __FILE__), [], '2.27.0', true);
                if (in_array(spinach_system_tab(), ['manage-books','manage-courses','manage-products'],true)) wp_enqueue_style('sn244-commerce',plugins_url('commerce-244.css',__FILE__),['spinach-workflow'],'2.27.0');
            }
            wp_enqueue_style('spinach-panel-layout-v22', plugins_url('panel-layout-v22.css', __FILE__), ['spinach-reference-admin'], '2.27.0');
            if (spinach_system_panel() === 'admin' && in_array(spinach_system_tab(), ['manage-classes','class-new','class-teachers','class-members','manage-handouts','advice'], true)) {
                wp_enqueue_style('spinach-admin-v241', plugins_url('admin-v241.css', __FILE__), ['spinach-panel-layout-v22','spinach-workflow'], '2.27.0');
                wp_enqueue_script('spinach-class-wizard', plugins_url('class-wizard.js', __FILE__), ['sn-online-classes'], '2.27.0', true);
            }
            wp_enqueue_script('spinach-panel-menu', plugins_url('panel-menu.js', __FILE__), [], '2.12.1', true);
            if (in_array(spinach_system_tab(), ['plan', 'study'], true) && spinach_system_panel() === 'student') {
                wp_enqueue_script('spinach-planner', plugins_url('planner.js', __FILE__), [], '2.12.1', true);
            }
            if (in_array(spinach_system_tab(), ['manage-courses', 'manage-books', 'manage-products', 'manage-textbooks', 'manage-settings', 'learning'], true)) {
                if (spinach_system_panel() === 'admin' && in_array(spinach_system_tab(), ['manage-courses', 'manage-books'], true)) {
                    wp_enqueue_script('spinach-product-workflow', plugins_url('product-workflow.js', __FILE__), ['spinach-catalog', 'spinach-workflow'], '2.27.0', true);
                }
                wp_enqueue_script('spinach-catalog', plugins_url('catalog.js', __FILE__), [], '2.27.0', true);
            }
            if(in_array(spinach_system_tab(),['library','library-featured'],true)){wp_enqueue_style('sn243-resources',plugins_url('library-v243.css',__FILE__),['spinach-panel-layout-v22'],'2.27.0');wp_enqueue_script('sn243-resources',plugins_url('library-v243.js',__FILE__),[],'2.27.0',true);}
            if (spinach_system_tab() === 'assign' && spinach_system_panel() === 'admin') {
                wp_enqueue_script('spinach-assignment', plugins_url('assignment.js', __FILE__), [], '2.12.1', true);
            }
            if (spinach_system_tab() === 'admin-builder' || (in_array(spinach_system_tab(), ['builder', 'exams'], true) && spinach_system_panel() === 'student')) {
                wp_enqueue_script('spinach-quiz', plugins_url('personal-quiz.js', __FILE__), [], '2.12.1', true);
            }
        }
    }
});

// The custom panel is not the public vendor theme. Supply only its missing base styles.
add_action('wp_enqueue_scripts', static function () {
    if (function_exists('sn_asset') && function_exists('sn_home_icon')) return;
    if (($_GET['spinach_panel'] ?? '') !== '1' && ($_GET['spinach_signin'] ?? '') !== '1') return;
    wp_enqueue_style('spinach-panel-compat', plugins_url('panel-compat.css', __FILE__), ['spinach-panel-typography'], '2.27.0');
}, 1000);

require_once __DIR__ . '/course-presentation.php';
require_once __DIR__.'/studio.php';
require_once __DIR__.'/course-ui/routes.php';
