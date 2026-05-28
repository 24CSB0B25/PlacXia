// Auth guard + helpers
const Auth = {
    user: null,

    async init(requiredRole = null) {
        try {
            const data = await API.get('/api/auth/me.php');
            Auth.user = data.user;
            if (requiredRole && Auth.user.role !== requiredRole) {
                window.location.href = Auth.dashboardFor(Auth.user.role);
                return null;
            }
            Auth.renderUserInfo();
            return Auth.user;
        } catch (_) {
            window.location.href = '/auth/login.html';
            return null;
        }
    },

    dashboardFor(role) {
        return { student: '/dashboard/student.html', recruiter: '/dashboard/recruiter.html', officer: '/dashboard/officer.html' }[role] || '/auth/login.html';
    },

    renderUserInfo() {
        document.querySelectorAll('.user-name').forEach(el => el.textContent = Auth.user?.name || '');
        document.querySelectorAll('.user-role').forEach(el => el.textContent = Auth.user?.role || '');
        document.querySelectorAll('.user-avatar').forEach(el => el.textContent = initials(Auth.user?.name));
    },

    async logout() {
        await API.post('/api/auth/logout.php').catch(() => { });
        window.location.href = '/auth/login.html';
    },
};
