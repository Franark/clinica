<?php
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión Clínica</title>
    <link rel="stylesheet" href="http://localhost/tobi/includes/assets/style.css">
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</head>
<body>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Clínica</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.0/main.min.css' rel='stylesheet' />
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .sidebar {
            height: 100%;
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            background-color: #81a3cf ;
            padding: 20px 0;
            border-radius: 0 10px 10px 0;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .sidebar .nav-link {
            color: #1e88e5;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            font-size: 16px;
        }
        .sidebar .nav-link i {
            margin-right: 10px;
            font-size: 20px;
        }
        .sidebar .nav-link:hover {
            background-color: #bbdefb;
            text-decoration: none;
        }
        .content {
            margin-left: 250px;
            padding: 20px;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                display: none;
            }
            .content {
                margin-left: 0;
            }
            .navbar-toggler {
                display: block;
            }
            .sidebar.active {
                width: 250px;
                display: block;
            }
        }
        .welcome-header {
            background-color: #e3f2fd;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        .welcome-header h1 {
            color: #1e88e5;
            font-size: 24px;
        }
        .welcome-header p {
            color: #4a90e2;
            font-size: 16px;
        }
        .icons {
            margin-top: 10px;
        }
        .icons i {
            font-size: 24px;
            color: #4a90e2;
            margin: 0 5px;
        }
        .patient-list, .calendar-section {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .patient-list h2, .calendar-section h2 {
            color: #1e88e5;
            margin-bottom: 15px;
        }
        .list-group-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        #calendar {
            max-width: 100%;
            margin: 0 auto;
        }
        .btn-ver-pacientes {
            background-color: #1e88e5;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }
        .btn-ver-pacientes:hover {
            background-color: #1565c0;
        }

         .classbutton {
        color:#ffffff;
        background-color: #81a3cf;
        border-radius: 25px;
        border-color: #81a3cf;
        }
    </style>
</head>
<body>
    <nav class="sidebar">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="lista_pacientes.php">
                    <i class="fas fa-users"></i> Lista de Pacientes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="perfil.php">
                    <i class="fas fa-user"></i> Perfil
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </li>
        </ul>
    </nav>
<div class="sidebar">
    <div class="logo">
        <img src="http://localhost/tobi/includes/assets/logo.png" alt="Logo del sistema">
    </div>
    <ul class="menu">
        <li><a href="http://localhost/tobi/pages/dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="http://localhost/tobi/pages/pacientes.php"><i class="fas fa-user-injured"></i> Pacientes</a></li>
        <!--<li><a href="http://localhost/tobi/pages/historial_clinico.php"><i class="fas fa-file-medical"></i> Historial Clínico</a></li>-->
        <li><a href="http://localhost/tobi/pages/seguimiento_clinico.php"><i class="fas fa-notes-medical"></i> Seguimiento Clínico</a></li>
        <li><a href="http://localhost/tobi/pages/tratamiento.php"><i class="fas fa-pills"></i> Tratamiento</a></li>
        <li><a href="http://localhost/tobi/pages/reportes.php"><i class="fas fa-calendar-check"></i> Reportes</a></li>
    </ul>
        <form action="http://localhost/tobi/includes/logout.php" method="post">
            <button class="classbutton" type="submit">Cerrar sesión</button>
        </form>

</div>

</body>
</html>
