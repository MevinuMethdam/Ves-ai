"""Island-wide Sri Lankan bus routes & stop coordinates covering all 9 provinces."""

from dataclasses import dataclass
from typing import Optional


@dataclass(frozen=True)
class BusStopSeed:
    name: str
    name_si: str
    lat: float
    lng: float
    aliases: tuple[str, ...] = ()


@dataclass(frozen=True)
class BusRouteSeed:
    route_number: str
    name: str
    origin: str
    destination: str
    provinces: str
    color_hex: str
    avg_speed_kmh: float
    stops: tuple[BusStopSeed, ...]


ROUTE_138 = BusRouteSeed(
    route_number="138",
    name="Pettah - Maharagama - Pannipitiya - Homagama",
    origin="Pettah",
    destination="Homagama",
    provinces="Western",
    color_hex="#D97706",
    avg_speed_kmh=25.0,
    stops=(
        BusStopSeed("Pettah", "පිටකොටුව", 6.9355, 79.8530, ("pitakotuwa", "fort", "central bus stand", "cbs", "kotuwa")),
        BusStopSeed("Town Hall", "ටවුන් හෝල්", 6.9158, 79.8636, ("viharamahadevi", "lipton circus", "townhall", "colombo 07")),
        BusStopSeed("Thummulla", "තුම්මුල්ල", 6.8986, 79.8594, ("thummulla", "havelock", "reid avenue")),
        BusStopSeed("Kirulapone", "කිරුළපන", 6.8794, 79.8768, ("kirulapona", "kirulapone", "high level")),
        BusStopSeed("Nugegoda", "නුගේගොඩ", 6.8726, 79.8886, ("nugegoda",)),
        BusStopSeed("Maharagama", "මහරගම", 6.8473, 79.9265, ("maharagama", "nawinna", "wattegedara")),
        BusStopSeed("Pannipitiya", "පන්නිපිටිය", 6.8467, 79.9491, ("pannipitiya", "polwatta", "dharmapala")),
        BusStopSeed("Kottawa", "කොට්ටාව", 6.8414, 79.9654, ("kottawa", "makumbura", "makubura")),
        BusStopSeed("Homagama", "හෝමාගම", 6.8442, 80.0023, ("homagama", "pitipana", "diyagama")),
    ),
)

ROUTE_122 = BusRouteSeed(
    route_number="122",
    name="Pettah - Maharagama - Avissawella - Ratnapura",
    origin="Pettah",
    destination="Ratnapura",
    provinces="Western → Sabaragamuwa",
    color_hex="#0D9488",
    avg_speed_kmh=32.0,
    stops=(
        BusStopSeed("Pettah", "පිටකොටුව", 6.9355, 79.8530, ("pettah", "pitakotuwa", "fort")),
        BusStopSeed("Borella", "බොරැල්ල", 6.9150, 79.8777, ("borella", "maradana")),
        BusStopSeed("Nugegoda", "නුගේගොඩ", 6.8726, 79.8886, ("nugegoda",)),
        BusStopSeed("Maharagama", "මහරගම", 6.8473, 79.9265, ("maharagama",)),
        BusStopSeed("Kottawa", "කොට්ටාව", 6.8414, 79.9654, ("kottawa", "makumbura")),
        BusStopSeed("Homagama", "හෝමාගම", 6.8442, 80.0023, ("homagama",)),
        BusStopSeed("Godagama", "ගොඩගම", 6.8515, 80.0329, ("godagama", "meegoda")),
        BusStopSeed("Meepe", "මීපේ", 6.8579, 80.0757, ("meepe", "padukka", "watareka")),
        BusStopSeed("Avissawella", "අවිස්සාවේල්ල", 6.9543, 80.2044, ("avissawella", "awissawella", "seethawaka")),
        BusStopSeed("Ratnapura", "රත්නපුර", 6.6828, 80.3992, ("ratnapura", "rathnapura", "gem city")),
    ),
)

ROUTE_01 = BusRouteSeed(
    route_number="01",
    name="Colombo Fort - Kadawatha - Kegalle - Kandy",
    origin="Colombo Fort",
    destination="Kandy",
    provinces="Western → Sabaragamuwa → Central",
    color_hex="#2563EB",
    avg_speed_kmh=38.0,
    stops=(
        BusStopSeed("Colombo Fort", "කොළඹ කොටුව", 6.9337, 79.8500, ("fort", "colombo", "pettah", "kotuwa")),
        BusStopSeed("Kadawatha", "කඩවත", 7.0019, 79.9510, ("kadawatha", "kiribathgoda")),
        BusStopSeed("Nittambuwa", "නිට්ටඹුව", 7.1436, 80.0956, ("nittambuwa", "yakkala")),
        BusStopSeed("Kegalle", "කෑගල්ල", 7.2513, 80.3464, ("kegalle", "warakapola", "nelumdeniya")),
        BusStopSeed("Mawanella", "මාවනැල්ල", 7.2535, 80.4457, ("mawanella",)),
        BusStopSeed("Kadugannawa", "කඩුගන්නාව", 7.2547, 80.5242, ("kadugannawa", "pilimathalawa")),
        BusStopSeed("Kandy", "මහනුවර", 7.2906, 80.6337, ("kandy", "mahanuwara", "nuwara")),
    ),
)

ROUTE_02 = BusRouteSeed(
    route_number="02",
    name="Colombo Fort - Kalutara - Galle - Matara",
    origin="Colombo Fort",
    destination="Matara",
    provinces="Western → Southern",
    color_hex="#0284C7",
    avg_speed_kmh=40.0,
    stops=(
        BusStopSeed("Colombo Fort", "කොළඹ කොටුව", 6.9337, 79.8500, ("fort", "colombo", "pettah")),
        BusStopSeed("Panadura", "පානදුර", 6.7132, 79.9026, ("panadura", "moratuwa", "dehiwala")),
        BusStopSeed("Kalutara", "කළුතර", 6.5854, 79.9607, ("kalutara", "wadduwa")),
        BusStopSeed("Bentota", "බෙන්තොට", 6.4250, 79.9958, ("bentota", "aluthgama", "beruwala")),
        BusStopSeed("Hikkaduwa", "හික්කඩුව", 6.1395, 80.1063, ("hikkaduwa", "ambalangoda")),
        BusStopSeed("Galle", "ගාල්ල", 6.0535, 80.2210, ("galle", "gaalla")),
        BusStopSeed("Matara", "මාතර", 5.9549, 80.5550, ("matara", "weligama")),
    ),
)

ROUTE_15 = BusRouteSeed(
    route_number="15",
    name="Colombo Fort - Kurunegala - Dambulla - Anuradhapura",
    origin="Colombo Fort",
    destination="Anuradhapura",
    provinces="Western → North Western → Central → North Central",
    color_hex="#7C3AED",
    avg_speed_kmh=42.0,
    stops=(
        BusStopSeed("Colombo Fort", "කොළඹ කොටුව", 6.9337, 79.8500, ("fort", "colombo", "pettah")),
        BusStopSeed("Kurunegala", "කුරුණෑගල", 7.4863, 80.3623, ("kurunegala", "alawwa", "narammala")),
        BusStopSeed("Dambulla", "දඹුල්ල", 7.8742, 80.6511, ("dambulla", "galewela")),
        BusStopSeed("Anuradhapura", "අනුරාධපුර", 8.3114, 80.4037, ("anuradhapura", "kekirawa", "maradankadawala")),
    ),
)

ROUTE_87 = BusRouteSeed(
    route_number="87",
    name="Colombo Fort - Vavuniya - Kilinochchi - Jaffna",
    origin="Colombo Fort",
    destination="Jaffna",
    provinces="Western → North Western → North Central → Northern",
    color_hex="#E11D48",
    avg_speed_kmh=45.0,
    stops=(
        BusStopSeed("Colombo Fort", "කොළඹ කොටුව", 6.9337, 79.8500, ("fort", "colombo", "pettah")),
        BusStopSeed("Dambulla", "දඹුල්ල", 7.8742, 80.6511, ("dambulla", "medawachchiya")),
        BusStopSeed("Vavuniya", "වවුනියාව", 8.7514, 80.4971, ("vavuniya", "wawuniya")),
        BusStopSeed("Kilinochchi", "කිලිනොච්චිය", 9.3803, 80.3770, ("kilinochchi", "mankulam")),
        BusStopSeed("Jaffna", "යාපනය", 9.6615, 80.0255, ("jaffna", "yapanaya", "chavakachcheri", "யாழ்ப்பாணம்")),
    ),
)

ROUTE_48 = BusRouteSeed(
    route_number="48",
    name="Colombo Fort - Polonnaruwa - Batticaloa",
    origin="Colombo Fort",
    destination="Batticaloa",
    provinces="Western → North Central → Eastern",
    color_hex="#EA580C",
    avg_speed_kmh=42.0,
    stops=(
        BusStopSeed("Colombo Fort", "කොළඹ කොටුව", 6.9337, 79.8500, ("fort", "colombo", "pettah")),
        BusStopSeed("Kurunegala", "කුරුණෑගල", 7.4863, 80.3623, ("kurunegala",)),
        BusStopSeed("Habarana", "හබරණ", 8.0363, 80.7514, ("habarana", "dambulla", "minneriya")),
        BusStopSeed("Polonnaruwa", "පොළොන්නරුව", 7.9403, 81.0188, ("polonnaruwa", "kaduruwela")),
        BusStopSeed("Batticaloa", "මඩකලපුව", 7.7310, 81.6747, ("batticaloa", "madakalapuwa", "valaichchenai", "மட்டக்களப்பு")),
    ),
)

ROUTE_99 = BusRouteSeed(
    route_number="99",
    name="Colombo Fort - Ratnapura - Balangoda - Haputale - Badulla",
    origin="Colombo Fort",
    destination="Badulla",
    provinces="Western → Sabaragamuwa → Uva",
    color_hex="#16A34A",
    avg_speed_kmh=34.0,
    stops=(
        BusStopSeed("Colombo Fort", "කොළඹ කොටුව", 6.9337, 79.8500, ("fort", "colombo", "pettah")),
        BusStopSeed("Ratnapura", "රත්නපුර", 6.6828, 80.3992, ("ratnapura", "pelmadulla")),
        BusStopSeed("Balangoda", "බලංගොඩ", 6.6512, 80.7037, ("balangoda", "belihuloya")),
        BusStopSeed("Haputale", "හපුතලේ", 6.7658, 80.9510, ("haputale", "beragala")),
        BusStopSeed("Bandarawela", "බණ්ඩාරවෙල", 6.8259, 80.9982, ("bandarawela", "diyatalawa")),
        BusStopSeed("Badulla", "බදුල්ල", 6.9934, 81.0550, ("badulla", "hali ela")),
    ),
)

ROUTES_BY_NUMBER: dict[str, BusRouteSeed] = {
    "138": ROUTE_138,
    "122": ROUTE_122,
    "01": ROUTE_01,
    "02": ROUTE_02,
    "15": ROUTE_15,
    "87": ROUTE_87,
    "48": ROUTE_48,
    "99": ROUTE_99,
}


def normalize_route_number(route_number: str) -> str:
    """Normalize route inputs like '1' -> '01', '2' -> '02'."""
    cleaned = (route_number or "").strip()
    if cleaned in ("1", "01"):
        return "01"
    if cleaned in ("2", "02"):
        return "02"
    return cleaned


def get_route(route_number: str) -> BusRouteSeed:
    """Return a seeded route, normalizing single-digit trunks and defaulting to 138 if unknown."""
    normalized = normalize_route_number(route_number)
    if normalized in ROUTES_BY_NUMBER:
        return ROUTES_BY_NUMBER[normalized]
    return ROUTE_138


def find_stop_in_route(route: BusRouteSeed, query: str) -> Optional[BusStopSeed]:
    """Match a stop name or alias (case-insensitive substring) within a route."""
    q = (query or "").strip().lower()
    if not q:
        return None
    for stop in route.stops:
        if q == stop.name.lower() or q == stop.name_si:
            return stop
    for stop in route.stops:
        if q in stop.name.lower() or stop.name.lower() in q:
            return stop
        if any(alias in q or q in alias for alias in stop.aliases):
            return stop
    return None


def find_any_matching_route_for_text(text: str) -> Optional[BusRouteSeed]:
    """Infer the best matching route from any Sri Lankan stop or city name mentioned in text."""
    lower = (text or "").lower()
    if not lower:
        return None
    for route in ROUTES_BY_NUMBER.values():
        for stop in route.stops:
            if stop.name.lower() in ("pettah", "colombo fort"):
                continue
            if stop.name.lower() in lower or stop.name_si in text:
                return route
            if any(alias in lower for alias in stop.aliases):
                return route
    return None


def resolve_stop_by_coords(route: BusRouteSeed, lat: float, lng: float) -> BusStopSeed:
    """Find the closest seeded stop on the route to given coordinates."""
    return min(
        route.stops,
        key=lambda s: (s.lat - lat) ** 2 + (s.lng - lng) ** 2,
    )
