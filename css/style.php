body {
    background-color: #f8f9fa;
    padding-bottom: 60px;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    margin-bottom: 20px;
    border: none;
    border-radius: 10px;
}

.card-header {
    border-radius: 10px 10px 0 0 !important;
}

.navbar-brand {
    font-weight: bold;
}

.table th {
    background-color: #343a40;
    color: white;
    font-weight: 500;
}

.btn-group .btn {
    margin: 0 5px;
}

.progress {
    background-color: #e9ecef;
    border-radius: 10px;
}

.alert {
    border-left: 4px solid;
    border-radius: 10px;
}

footer {
    background-color: #343a40;
    color: white;
    padding: 15px 0;
    text-align: center;
    position: fixed;
    bottom: 0;
    width: 100%;
    z-index: 999;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
}

::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 5px;
}

::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .btn-group .btn {
        padding: 5px 10px;
        font-size: 12px;
    }
    
    .container {
        padding: 0 15px;
    }
    
    footer {
        position: relative;
        margin-top: 30px;
    }
    
    body {
        padding-bottom: 0;
    }
}

/* Dashboard cards animation */
.card {
    transition: transform 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
}

/* Table row hover effect */
.table tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
    cursor: pointer;
}

/* Badge styles */
.badge {
    padding: 6px 12px;
    font-weight: 500;
}

/* Button styles */
.btn {
    border-radius: 5px;
    font-weight: 500;
}

.btn-lg {
    padding: 10px 20px;
}

/* Form control focus effect */
.form-control:focus, .btn:focus {
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    border-color: #80bdff;
}

/* Progress bar animation */
.progress-bar {
    transition: width 0.6s ease;
}