<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    :root {
        --primary-color: #6366f1;
        --primary-hover: #4f46e5;
        --secondary-color: #ec4899;
        --accent-color: #10b981;
        --bg-gradient: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        --card-bg: rgba(255, 255, 255, 0.9);
        --sidebar-bg: #ffffff;
        --text-main: #1f2937;
        --text-muted: #6b7280;
        --glass-border: rgba(255, 255, 255, 0.5);
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        --radius-lg: 1.25rem;
        --radius-md: 0.75rem;
    }

    * {
        transition: all 0.2s ease-in-out;
    }

    body {
        font-family: 'Inter', sans-serif;
        background: var(--bg-gradient);
        color: var(--text-main);
        min-height: 100vh;
        margin: 0;
        overflow-x: hidden;
    }

    h1, h2, h3, .navbar-brand {
        font-family: 'Outfit', sans-serif;
        font-weight: 700;
    }


    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes scaleIn {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }

    @keyframes slideInLeft {
        from { transform: translateX(-20px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    .animate-fade-up { animation: fadeInUp 0.6s ease-out forwards; }
    .animate-scale { animation: scaleIn 0.5s ease-out forwards; }
    .animate-slide-left { animation: slideInLeft 0.5s ease-out forwards; }


    .auth-container {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }

    .auth-card-modern {
        display: flex;
        background: var(--card-bg);
        backdrop-filter: blur(10px);
        border: 1px solid var(--glass-border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        width: 100%;
        max-width: 1000px;
        overflow: hidden;
        min-height: 600px;
    }

    .auth-form-side {
        flex: 1;
        padding: 4rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .auth-image-side {
        flex: 1;
        background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        padding: 3rem;
        text-align: center;
        position: relative;
    }

    .auth-image-side::after {
        content: '';
        position: absolute;
        width: 100%;
        height: 100%;
        background: url('https://www.transparenttextures.com/patterns/cubes.png');
        opacity: 0.1;
    }


    .dashboard-wrapper {
        display: flex;
        min-height: 100vh;
    }

    .modern-sidebar {
        width: 280px;
        background: var(--sidebar-bg);
        box-shadow: var(--shadow-md);
        padding: 2rem 1.5rem;
        display: flex;
        flex-direction: column;
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        z-index: 100;
    }

    .main-content {
        margin-left: 280px;
        flex: 1;
        padding: 2.5rem;
        background: #f9fafb;
    }

    .nav-item-modern {
        display: flex;
        align-items: center;
        padding: 0.875rem 1.25rem;
        margin-bottom: 0.5rem;
        border-radius: var(--radius-md);
        text-decoration: none;
        color: var(--text-muted);
        font-weight: 500;
    }

    .nav-item-modern:hover, .nav-item-modern.active {
        background: rgba(99, 102, 241, 0.1);
        color: var(--primary-color);
    }

    .nav-item-modern i {
        margin-right: 1rem;
        font-size: 1.25rem;
    }


    .stat-card {
        background: white;
        padding: 1.5rem;
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-sm);
        border: 1px solid #f3f4f6;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }

    .icon-box {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
    }


    .btn-modern {
        padding: 0.75rem 1.5rem;
        border-radius: var(--radius-md);
        font-weight: 600;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .btn-modern:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-primary-modern {
        background: var(--primary-color);
        color: white;
        border: none;
    }

    .btn-primary-modern:hover {
        background: var(--primary-hover);
        color: white;
    }


    .form-control-modern {
        padding: 0.75rem 1rem;
        border-radius: var(--radius-md);
        border: 1px solid #e5e7eb;
        background: #f9fafb;
    }

    .form-control-modern:focus {
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        border-color: var(--primary-color);
        background: white;
    }

    @media (max-width: 992px) {
        .auth-image-side { display: none; }
        .modern-sidebar { transform: translateX(-100%); transition: transform 0.3s ease; }
        .modern-sidebar.active { transform: translateX(0); }
        .main-content { margin-left: 0; }
    }
</style>
