<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laravel</title>
    <link href="{{ asset('css/assistant.css') }}" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Assistant', sans-serif;
            background: #f8fafc;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        header {
            background: white;
            padding: 20px 0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 40px;
        }
        h1 {
            color: #0f172a;
            margin-bottom: 10px;
        }
        .welcome {
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        .welcome h2 {
            color: #475569;
            margin-bottom: 20px;
            font-size: 24px;
        }
        .links {
            margin-top: 30px;
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        a {
            display: inline-block;
            padding: 10px 20px;
            background: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background 0.3s;
        }
        a:hover {
            background: #2563eb;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Laravel</h1>
        </div>
    </header>
    
    <div class="container">
        <div class="welcome">
            <h2>Welcome to your Laravel application</h2>
            <p>You have a clean, fresh Laravel installation. Start building your amazing application!</p>
            <div class="links">
                <a href="https://laravel.com/docs" target="_blank">Documentation</a>
                <a href="https://laravel.com/community" target="_blank">Community</a>
            </div>
        </div>
    </div>
</body>
</html>
