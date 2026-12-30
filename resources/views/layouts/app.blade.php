<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Missing Box')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', '"IBM Plex Sans Thai"', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        ink: '#1E1B2E',
                        cream: '#FFFBF4',
                        coral: '#FF5470',
                        sunny: '#FFD166',
                        mint: '#06D6A0',
                        sky: '#2EC4B6',
                        berry: '#6C5CE7',
                    }
                }
            }
        };
    </script>
    <style>
        body {
            background-color: #FFFBF4;
            background-image:
                radial-gradient(at 8% 12%, rgba(255, 209, 102, 0.28) 0px, transparent 42%),
                radial-gradient(at 92% 8%, rgba(255, 84, 112, 0.16) 0px, transparent 38%),
                radial-gradient(at 88% 88%, rgba(6, 214, 160, 0.18) 0px, transparent 42%),
                radial-gradient(at 12% 85%, rgba(108, 92, 231, 0.14) 0px, transparent 40%),
                radial-gradient(#E8DFCF 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 100% 100%, 100% 100%, 22px 22px;
            color: #1E1B2E;
        }
        .pop-card {
            background: #FFFFFF;
            border: 2px solid #1E1B2E;
            box-shadow: 0 5px 0 #1E1B2E;
        }
        .pop-card-soft {
            background: #FFFFFF;
            border: 2px solid #1E1B2E;
            box-shadow: 0 4px 0 rgba(30, 27, 46, 0.14);
        }
        .keycap-btn {
            border: 2px solid #1E1B2E;
            box-shadow: 0 4px 0 #1E1B2E;
            transition: transform 0.08s ease, box-shadow 0.08s ease, background-color 0.15s ease;
        }
        .keycap-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 0 #1E1B2E;
        }
        .keycap-btn:active {
            transform: translateY(3px);
            box-shadow: 0 1px 0 #1E1B2E;
        }
        .keycap-slot {
            border: 2px solid #1E1B2E;
            box-shadow: 0 3px 0 #1E1B2E;
            transition: all 0.12s ease;
        }
        .keycap-slot:focus {
            outline: none;
            background-color: #FFF7D6;
            border-color: #FF5470;
            box-shadow: 0 4px 0 #FF5470;
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="min-h-screen overflow-x-hidden font-sans antialiased selection:bg-sunny selection:text-ink">
    @yield('content')
</body>
</html>
