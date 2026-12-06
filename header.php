<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mbwambo Boutique MIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #f4f6f9; }
        .content { padding: 20px; }
        .stats-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .stats-card .number { font-size: 2rem; font-weight: bold; color: #2c3e50; }
        .stats-card .label { color: #7f8c8d; }
        .low-stock { background-color: #f8d7da !important; }
        .login-container { max-width: 400px; margin: 100px auto; padding: 30px; background: white; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        .sidebar { min-height: 100vh; background: #2c3e50; position: fixed; top: 0; left: 0; width: 250px; padding: 20px; }
        .sidebar .nav-link { color: #ecf0f1; padding: 10px 15px; border-radius: 5px; margin-bottom: 2px; }
        .sidebar .nav-link:hover { background: #34495e; }
        .sidebar .nav-link.active { background: #1abc9c; color: white; }
        .flash-message { position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px; }
        @media (max-width: 768px) { .sidebar { width: 100%; position: relative; min-height: auto; } .content { margin-left: 0; } }
    </style>
</head>
<body>