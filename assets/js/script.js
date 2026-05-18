/**
 * QuizFlow Premium Scripts
 * Centralized Custom JS for the ERP Module
 */

$(document).ready(function() {
    // Add any global initialization logic here
    console.log("QuizFlow ERP Loaded Successfully.");

    // Theme Toggle Logic
    $('#theme-toggle').on('click', function(e) {
        e.preventDefault();
        const body = $('body');
        const navbar = $('.main-header');
        const icon = $(this).find('i');

        if (body.hasClass('dark-mode')) {
            // Switch to Light Mode
            body.removeClass('dark-mode');
            navbar.removeClass('navbar-dark bg-dark').addClass('navbar-white navbar-light');
            icon.removeClass('fa-sun').addClass('fa-moon');
            localStorage.setItem('theme', 'light');
        } else {
            // Switch to Dark Mode
            body.addClass('dark-mode');
            navbar.removeClass('navbar-white navbar-light').addClass('navbar-dark bg-dark');
            icon.removeClass('fa-moon').addClass('fa-sun');
            localStorage.setItem('theme', 'dark');
        }
    });
});

// Notifications Logic
function markAllNotificationsRead() {
    $.post('mark_notifications_read.php', function(data) {
        let res = JSON.parse(data);
        if (res.success) {
            $('.navbar-badge').remove();
            $('.dropdown-menu .dropdown-item').removeClass('bg-light').find('.text-primary').removeClass('text-primary').addClass('text-muted');
            $('.dropdown-menu .dropdown-item .font-weight-bold').removeClass('font-weight-bold');
            $('.dropdown-header').text('0 Unread Notifications');
        }
    });
}
