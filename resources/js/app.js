import './bootstrap';
import './components/toast';

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        if (document.body && document.body.classList.contains('role-superadmin')) {
            import('./services/superadmin-motion.js').then(({ initSuperAdminMotion }) => {
                initSuperAdminMotion('global');
            });
        }
    });
}
