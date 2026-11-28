<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Master Map</title>
    <style>
        /* 1. Page ko strictly A4 Portrait aur margin 5mm pe set karo */
        @page { 
            size: A4 portrait; 
            margin: 5mm; 
        }
        
        body, html {
            margin: 0;
            padding: 0;
            height: 100%; /* Height 100% zaroori hai taaki flex properly kaam kare */
            background: #fff;
            font-family: Arial, sans-serif;
            overflow: hidden; /* Extra pages rokne ke liye */
        }

        /* 2. Main Container (Jo header aur map ko vertical divide karega) */
        .page-container {
            display: flex;
            flex-direction: column;
            height: 100%; 
            width: 100%;
        }

        /* 3. Header Wrapper (Isme hum koi flex use nahi karenge, isko natural Block rehne denge) */
        .header-wrapper {
            width: 100%;
            display: block; 
            /* Yahan humne koi extra margin/padding nahi di hai, aapka component jaisa hai waisa failega */
        }

        /* 4. Map Container (Bachi hui saari jagah le lega aur map ko exactly center me rakhega) */
        .map-container {
            flex-grow: 1; /* Automatically takes all remaining space below the header */
            min-height: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            padding: 5px;
            box-sizing: border-box;
            overflow: hidden;
            page-break-inside: avoid;
        }

        /* 5. Map Image (Resize hoke fit ho jayega) */
        #mapImage {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    
    <div class="page-container">
        
        <!-- Header apni aukaat aur styling ke hisaab se normal render hoga -->
        <div class="header-wrapper">
            <x-print-header :company="$company" :branch="$branch" />
        </div>

        <!-- Map naturally center ho jayega bache hue hisse me -->
        <div class="map-container">
            <img id="mapImage" src="" alt="Loading Map...">
        </div>

    </div>

    <script>
        // Storage se fetch karne ki jagah parent window se direct Image li
        let mapData = (window.opener && window.opener.printMapDataImage) ? window.opener.printMapDataImage : null;

        // 🔥 Dynamic PDF File Name Set karein
        if (window.opener && window.opener.printMapTitle) {
            document.title = window.opener.printMapTitle;
            window.opener.printMapTitle = null;
        }
        
        if(mapData) {
            document.getElementById('mapImage').src = mapData;
            
            // Reference clear karo
            if(window.opener) window.opener.printMapDataImage = null; 
            
            document.getElementById('mapImage').onload = function() {
                setTimeout(function() {
                    window.print();
                    setTimeout(function() { window.close(); }, 500); 
                }, 500);
            };
        } else {
            document.body.innerHTML = "<h3 style='text-align:center; margin-top:50px; color:red;'>No Map Data Found to Print. Please go back, refresh the map, and try again.</h3>";
        }
    </script>
</body>
</html>