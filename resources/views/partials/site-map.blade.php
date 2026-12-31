<svg class="map-art" viewBox="0 0 960 470" role="img" aria-labelledby="map-title">
    <title id="map-title">Plan of the resort: rooms behind the pool, two tents to the east, and the beach and jetty to the south</title>
    <path d="M0 372c120-14 210 10 330-2s240 14 360 0 190 4 270-6v106H0Z" fill="#cfe3e6"/>
    <path d="M0 296c140-10 240 8 380-2s260 10 380 0 130 4 200-2v72c-80 10-150-8-270 6s-240-12-360 0-210-12-330 2Z" fill="#ecdcb6"/>
    <path d="M0 390c120-14 210 10 330-2s240 14 360 0 190 4 270-6M0 414c120-14 210 10 330-2s240 14 360 0 190 4 270-6" fill="none" stroke="#7fb0b8" stroke-width="1.5"/>
    <g fill="#7c9a6a">@foreach ([[70, 90], [120, 150], [60, 220], [180, 70], [470, 60], [480, 250], [890, 90], [905, 200], [870, 268], [330, 40], [420, 40], [560, 40], [640, 30], [780, 34], [150, 262], [520, 200]] as [$x, $y])<circle cx="{{ $x }}" cy="{{ $y }}" r="{{ 13 + ($x + $y) % 9 }}"/>@endforeach</g>
    <path d="M452 125h126M720 176v24M720 298v14" fill="none" stroke="#a89f8c" stroke-width="7" stroke-dasharray="9 5"/>
    <g fill="#fff" stroke="#0c0f16" stroke-width="2">
        <rect x="240" y="92" width="210" height="66"/><path d="M282 92v66M324 92v66M366 92v66M408 92v66"/>
        <rect x="580" y="84" width="280" height="92"/><path d="m580 84 46 46-46 46M626 130h188M860 84l-46 46 46 46M673 84v92M767 84v92"/>
        <rect x="620" y="200" width="200" height="68"/><path d="m620 200 34 34-34 34M654 234h132M820 200l-34 34 34 34M720 200v68"/>
    </g>
    <rect x="284" y="184" width="122" height="78" fill="#79c9cf" stroke="#0c0f16" stroke-width="2"/>
    <path d="M430 330v96" stroke="#6d4a2c" stroke-width="10"/>
    <g text-anchor="middle"><text x="345" y="76">Rooms and flats</text><text x="345" y="228">Pool</text><text x="720" y="72">Restaurant Tent</text><text x="720" y="290">Lounge Tent</text><text x="720" y="336">Beachfront</text><text x="430" y="452">Jetty</text><text x="130" y="444">Atlantic Ocean</text></g>
</svg>
<p class="caption" style="text-align:center">A sketch of the resort, not to scale.</p>
