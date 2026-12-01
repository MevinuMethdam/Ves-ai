<?php

namespace Database\Seeders;

use App\Models\ActiveBus;
use App\Models\BusRoute;
use App\Models\BusStop;
use App\Models\CommuterReport;
use Illuminate\Database\Seeder;

class SriLankaTransitSeeder extends Seeder
{
    public function run(): void
    {
        $routesData = [
            [
                'route_number' => '138',
                'name' => 'Pettah - Nugegoda - Maharagama - Pannipitiya - Kottawa - Homagama',
                'origin' => 'Pettah',
                'destination' => 'Homagama',
                'provinces' => 'Western',
                'color_hex' => '#D97706',
                'avg_speed_kmh' => 25.0,
                'estimated_trip_minutes' => 65,
                'stops' => [
                    ['name' => 'Pettah', 'name_si' => 'පිටකොටුව', 'lat' => 6.9355, 'lng' => 79.8530, 'aliases' => ['pitakotuwa', 'fort', 'cbs', 'kotuwa']],
                    ['name' => 'Town Hall', 'name_si' => 'ටවුන් හෝල්', 'lat' => 6.9158, 'lng' => 79.8636, 'aliases' => ['viharamahadevi', 'lipton circus']],
                    ['name' => 'Thummulla', 'name_si' => 'තුම්මුල්ල', 'lat' => 6.8986, 'lng' => 79.8594, 'aliases' => ['thummulla', 'havelock']],
                    ['name' => 'Kirulapone', 'name_si' => 'කිරුළපන', 'lat' => 6.8794, 'lng' => 79.8768, 'aliases' => ['kirulapona']],
                    ['name' => 'Nugegoda', 'name_si' => 'නුගේගොඩ', 'lat' => 6.8726, 'lng' => 79.8886, 'aliases' => ['delkanda', 'gamsabha']],
                    ['name' => 'Maharagama', 'name_si' => 'මහරගම', 'lat' => 6.8473, 'lng' => 79.9265, 'aliases' => ['nawinna', 'wattegedara']],
                    ['name' => 'Pannipitiya', 'name_si' => 'පන්නිපිටිය', 'lat' => 6.8467, 'lng' => 79.9491, 'aliases' => ['polwatta', 'dharmapala']],
                    ['name' => 'Kottawa', 'name_si' => 'කොට්ටාව', 'lat' => 6.8414, 'lng' => 79.9654, 'aliases' => ['makumbura', 'makubura']],
                    ['name' => 'Homagama', 'name_si' => 'හෝමාගම', 'lat' => 6.8442, 'lng' => 80.0023, 'aliases' => ['pitipana', 'diyagama']],
                ],
            ],
            [
                'route_number' => '122',
                'name' => 'Pettah - Borella - Maharagama - Homagama - Avissawella - Ratnapura',
                'origin' => 'Pettah',
                'destination' => 'Ratnapura',
                'provinces' => 'Western → Sabaragamuwa',
                'color_hex' => '#0D9488',
                'avg_speed_kmh' => 32.0,
                'estimated_trip_minutes' => 150,
                'stops' => [
                    ['name' => 'Pettah', 'name_si' => 'පිටකොටුව', 'lat' => 6.9355, 'lng' => 79.8530, 'aliases' => ['pitakotuwa', 'fort']],
                    ['name' => 'Borella', 'name_si' => 'බොරැල්ල', 'lat' => 6.9150, 'lng' => 79.8777, 'aliases' => ['maradana']],
                    ['name' => 'Nugegoda', 'name_si' => 'නුගේගොඩ', 'lat' => 6.8726, 'lng' => 79.8886, 'aliases' => ['nugegoda']],
                    ['name' => 'Maharagama', 'name_si' => 'මහරගම', 'lat' => 6.8473, 'lng' => 79.9265, 'aliases' => ['maharagama']],
                    ['name' => 'Kottawa', 'name_si' => 'කොට්ටාව', 'lat' => 6.8414, 'lng' => 79.9654, 'aliases' => ['makumbura']],
                    ['name' => 'Homagama', 'name_si' => 'හෝමාගම', 'lat' => 6.8442, 'lng' => 80.0023, 'aliases' => ['homagama']],
                    ['name' => 'Godagama', 'name_si' => 'ගොඩගම', 'lat' => 6.8515, 'lng' => 80.0329, 'aliases' => ['meegoda']],
                    ['name' => 'Meepe', 'name_si' => 'මීපේ', 'lat' => 6.8579, 'lng' => 80.0757, 'aliases' => ['padukka', 'watareka']],
                    ['name' => 'Avissawella', 'name_si' => 'අවිස්සාවේල්ල', 'lat' => 6.9543, 'lng' => 80.2044, 'aliases' => ['awissawella', 'seethawaka']],
                    ['name' => 'Ratnapura', 'name_si' => 'රත්නපුර', 'lat' => 6.6828, 'lng' => 80.3992, 'aliases' => ['rathnapura']],
                ],
            ],
            [
                'route_number' => '01',
                'name' => 'Colombo Fort - Kadawatha - Nittambuwa - Kegalle - Mawanella - Kadugannawa - Kandy',
                'origin' => 'Colombo Fort',
                'destination' => 'Kandy',
                'provinces' => 'Western → Sabaragamuwa → Central',
                'color_hex' => '#2563EB',
                'avg_speed_kmh' => 38.0,
                'estimated_trip_minutes' => 195,
                'stops' => [
                    ['name' => 'Colombo Fort', 'name_si' => 'කොළඹ කොටුව', 'lat' => 6.9337, 'lng' => 79.8500, 'aliases' => ['fort', 'pettah']],
                    ['name' => 'Kadawatha', 'name_si' => 'කඩවත', 'lat' => 7.0019, 'lng' => 79.9510, 'aliases' => ['kiribathgoda']],
                    ['name' => 'Nittambuwa', 'name_si' => 'නිට්ටඹුව', 'lat' => 7.1436, 'lng' => 80.0956, 'aliases' => ['yakkala']],
                    ['name' => 'Kegalle', 'name_si' => 'කෑගල්ල', 'lat' => 7.2513, 'lng' => 80.3464, 'aliases' => ['warakapola', 'nelumdeniya']],
                    ['name' => 'Mawanella', 'name_si' => 'මාවනැල්ල', 'lat' => 7.2535, 'lng' => 80.4457, 'aliases' => ['mawanella']],
                    ['name' => 'Kadugannawa', 'name_si' => 'කඩුගන්නාව', 'lat' => 7.2547, 'lng' => 80.5242, 'aliases' => ['pilimathalawa']],
                    ['name' => 'Kandy', 'name_si' => 'මහනුවර', 'lat' => 7.2906, 'lng' => 80.6337, 'aliases' => ['mahanuwara', 'peradeniya']],
                ],
            ],
            [
                'route_number' => '02',
                'name' => 'Colombo Fort - Panadura - Kalutara - Bentota - Hikkaduwa - Galle - Matara',
                'origin' => 'Colombo Fort',
                'destination' => 'Matara',
                'provinces' => 'Western → Southern',
                'color_hex' => '#0284C7',
                'avg_speed_kmh' => 40.0,
                'estimated_trip_minutes' => 230,
                'stops' => [
                    ['name' => 'Colombo Fort', 'name_si' => 'කොළඹ කොටුව', 'lat' => 6.9337, 'lng' => 79.8500, 'aliases' => ['fort', 'pettah']],
                    ['name' => 'Panadura', 'name_si' => 'පානදුර', 'lat' => 6.7132, 'lng' => 79.9026, 'aliases' => ['moratuwa', 'dehiwala']],
                    ['name' => 'Kalutara', 'name_si' => 'කළුතර', 'lat' => 6.5854, 'lng' => 79.9607, 'aliases' => ['wadduwa']],
                    ['name' => 'Bentota', 'name_si' => 'බෙන්තොට', 'lat' => 6.4250, 'lng' => 79.9958, 'aliases' => ['aluthgama', 'beruwala']],
                    ['name' => 'Hikkaduwa', 'name_si' => 'හික්කඩුව', 'lat' => 6.1395, 'lng' => 80.1063, 'aliases' => ['ambalangoda']],
                    ['name' => 'Galle', 'name_si' => 'ගාල්ල', 'lat' => 6.0535, 'lng' => 80.2210, 'aliases' => ['gaalla']],
                    ['name' => 'Matara', 'name_si' => 'මාතර', 'lat' => 5.9549, 'lng' => 80.5550, 'aliases' => ['weligama']],
                ],
            ],
            [
                'route_number' => '15',
                'name' => 'Colombo Fort - Kurunegala - Dambulla - Anuradhapura',
                'origin' => 'Colombo Fort',
                'destination' => 'Anuradhapura',
                'provinces' => 'Western → North Western → Central → North Central',
                'color_hex' => '#7C3AED',
                'avg_speed_kmh' => 42.0,
                'estimated_trip_minutes' => 280,
                'stops' => [
                    ['name' => 'Colombo Fort', 'name_si' => 'කොළඹ කොටුව', 'lat' => 6.9337, 'lng' => 79.8500, 'aliases' => ['fort', 'pettah']],
                    ['name' => 'Kurunegala', 'name_si' => 'කුරුණෑගල', 'lat' => 7.4863, 'lng' => 80.3623, 'aliases' => ['alawwa', 'narammala']],
                    ['name' => 'Dambulla', 'name_si' => 'දඹුල්ල', 'lat' => 7.8742, 'lng' => 80.6511, 'aliases' => ['galewela']],
                    ['name' => 'Anuradhapura', 'name_si' => 'අනුරාධපුර', 'lat' => 8.3114, 'lng' => 80.4037, 'aliases' => ['kekirawa']],
                ],
            ],
            [
                'route_number' => '87',
                'name' => 'Colombo Fort - Vavuniya - Kilinochchi - Jaffna',
                'origin' => 'Colombo Fort',
                'destination' => 'Jaffna',
                'provinces' => 'Western → North Western → North Central → Northern',
                'color_hex' => '#E11D48',
                'avg_speed_kmh' => 45.0,
                'estimated_trip_minutes' => 480,
                'stops' => [
                    ['name' => 'Colombo Fort', 'name_si' => 'කොළඹ කොටුව', 'lat' => 6.9337, 'lng' => 79.8500, 'aliases' => ['fort', 'pettah']],
                    ['name' => 'Dambulla', 'name_si' => 'දඹුල්ල', 'lat' => 7.8742, 'lng' => 80.6511, 'aliases' => ['medawachchiya']],
                    ['name' => 'Vavuniya', 'name_si' => 'වවුනියාව', 'lat' => 8.7514, 'lng' => 80.4971, 'aliases' => ['wawuniya']],
                    ['name' => 'Kilinochchi', 'name_si' => 'කිලිනොච්චිය', 'lat' => 9.3803, 'lng' => 80.3770, 'aliases' => ['mankulam']],
                    ['name' => 'Jaffna', 'name_si' => 'යාපනය', 'lat' => 9.6615, 'lng' => 80.0255, 'aliases' => ['yapanaya']],
                ],
            ],
            [
                'route_number' => '48',
                'name' => 'Colombo Fort - Polonnaruwa - Batticaloa',
                'origin' => 'Colombo Fort',
                'destination' => 'Batticaloa',
                'provinces' => 'Western → North Central → Eastern',
                'color_hex' => '#EA580C',
                'avg_speed_kmh' => 42.0,
                'estimated_trip_minutes' => 410,
                'stops' => [
                    ['name' => 'Colombo Fort', 'name_si' => 'කොළඹ කොටුව', 'lat' => 6.9337, 'lng' => 79.8500, 'aliases' => ['fort', 'pettah']],
                    ['name' => 'Kurunegala', 'name_si' => 'කුරුණෑගල', 'lat' => 7.4863, 'lng' => 80.3623, 'aliases' => ['kurunegala']],
                    ['name' => 'Habarana', 'name_si' => 'හබරණ', 'lat' => 8.0363, 'lng' => 80.7514, 'aliases' => ['minneriya']],
                    ['name' => 'Polonnaruwa', 'name_si' => 'පොළොන්නරුව', 'lat' => 7.9403, 'lng' => 81.0188, 'aliases' => ['kaduruwela']],
                    ['name' => 'Batticaloa', 'name_si' => 'මඩකලපුව', 'lat' => 7.7310, 'lng' => 81.6747, 'aliases' => ['madakalapuwa', 'valaichchenai']],
                ],
            ],
            [
                'route_number' => '99',
                'name' => 'Colombo Fort - Ratnapura - Balangoda - Haputale - Bandarawela - Badulla',
                'origin' => 'Colombo Fort',
                'destination' => 'Badulla',
                'provinces' => 'Western → Sabaragamuwa → Uva',
                'color_hex' => '#16A34A',
                'avg_speed_kmh' => 34.0,
                'estimated_trip_minutes' => 360,
                'stops' => [
                    ['name' => 'Colombo Fort', 'name_si' => 'කොළඹ කොටුව', 'lat' => 6.9337, 'lng' => 79.8500, 'aliases' => ['fort', 'pettah']],
                    ['name' => 'Ratnapura', 'name_si' => 'රත්නපුර', 'lat' => 6.6828, 'lng' => 80.3992, 'aliases' => ['pelmadulla']],
                    ['name' => 'Balangoda', 'name_si' => 'බලංගොඩ', 'lat' => 6.6512, 'lng' => 80.7037, 'aliases' => ['belihuloya']],
                    ['name' => 'Haputale', 'name_si' => 'හපුතලේ', 'lat' => 6.7658, 'lng' => 80.9510, 'aliases' => ['beragala']],
                    ['name' => 'Bandarawela', 'name_si' => 'බණ්ඩාරවෙල', 'lat' => 6.8259, 'lng' => 80.9982, 'aliases' => ['diyatalawa']],
                    ['name' => 'Badulla', 'name_si' => 'බදුල්ල', 'lat' => 6.9934, 'lng' => 81.0550, 'aliases' => ['hali ela']],
                ],
            ],
        ];

        $routesByNumber = [];
        foreach ($routesData as $rData) {
            $stops = $rData['stops'];
            unset($rData['stops']);
            $route = BusRoute::updateOrCreate(
                ['route_number' => $rData['route_number']],
                $rData
            );
            $this->seedStops($route, $stops);
            $routesByNumber[$route->route_number] = $route;
        }

        $activeBuses = [
            // Route 138 (Western Metro)
            ['bus_code' => 'WP-ND-4512', 'route' => '138', 'direction' => 'Toward Pettah', 'nearest_landmark' => 'Maharagama', 'crowd_level' => 'overcrowded', 'lat' => 6.8473, 'lng' => 79.9265, 'conf' => 0.92, 'eta' => 9, 'mins' => 2],
            ['bus_code' => 'WP-NC-8810', 'route' => '138', 'direction' => 'Toward Pettah', 'nearest_landmark' => 'Pannipitiya', 'crowd_level' => 'low', 'lat' => 6.8467, 'lng' => 79.9491, 'conf' => 0.89, 'eta' => 6, 'mins' => 3],
            ['bus_code' => 'WP-NB-7741', 'route' => '138', 'direction' => 'Toward Homagama', 'nearest_landmark' => 'Nugegoda', 'crowd_level' => 'medium', 'lat' => 6.8726, 'lng' => 79.8886, 'conf' => 0.91, 'eta' => 8, 'mins' => 1],
            // Route 122 (Western -> Sabaragamuwa)
            ['bus_code' => 'WP-ND-1190', 'route' => '122', 'direction' => 'Toward Pettah', 'nearest_landmark' => 'Meepe', 'crowd_level' => 'medium', 'lat' => 6.8579, 'lng' => 80.0757, 'conf' => 0.85, 'eta' => 11, 'mins' => 5],
            ['bus_code' => 'SG-NA-3318', 'route' => '122', 'direction' => 'Toward Ratnapura', 'nearest_landmark' => 'Avissawella', 'crowd_level' => 'high', 'lat' => 6.9543, 'lng' => 80.2044, 'conf' => 0.87, 'eta' => 28, 'mins' => 3],
            // Route 01 (Colombo -> Kandy)
            ['bus_code' => 'CP-NC-9021', 'route' => '01', 'direction' => 'Toward Kandy', 'nearest_landmark' => 'Kegalle', 'crowd_level' => 'medium', 'lat' => 7.2513, 'lng' => 80.3464, 'conf' => 0.90, 'eta' => 18, 'mins' => 2],
            ['bus_code' => 'WP-NE-5510', 'route' => '01', 'direction' => 'Toward Colombo Fort', 'nearest_landmark' => 'Nittambuwa', 'crowd_level' => 'high', 'lat' => 7.1436, 'lng' => 80.0956, 'conf' => 0.88, 'eta' => 24, 'mins' => 4],
            // Route 02 (Colombo -> Galle -> Matara)
            ['bus_code' => 'SP-ND-7402', 'route' => '02', 'direction' => 'Toward Matara', 'nearest_landmark' => 'Bentota', 'crowd_level' => 'low', 'lat' => 6.4250, 'lng' => 79.9958, 'conf' => 0.93, 'eta' => 32, 'mins' => 2],
            ['bus_code' => 'SP-NB-1988', 'route' => '02', 'direction' => 'Toward Colombo Fort', 'nearest_landmark' => 'Kalutara', 'crowd_level' => 'overcrowded', 'lat' => 6.5854, 'lng' => 79.9607, 'conf' => 0.91, 'eta' => 21, 'mins' => 1],
            // Route 15 (Colombo -> Anuradhapura)
            ['bus_code' => 'NW-NC-4420', 'route' => '15', 'direction' => 'Toward Anuradhapura', 'nearest_landmark' => 'Kurunegala', 'crowd_level' => 'medium', 'lat' => 7.4863, 'lng' => 80.3623, 'conf' => 0.87, 'eta' => 42, 'mins' => 3],
            // Route 87 (Colombo -> Jaffna)
            ['bus_code' => 'NP-NA-8701', 'route' => '87', 'direction' => 'Toward Jaffna', 'nearest_landmark' => 'Vavuniya', 'crowd_level' => 'low', 'lat' => 8.7514, 'lng' => 80.4971, 'conf' => 0.90, 'eta' => 48, 'mins' => 4],
            // Route 48 (Colombo -> Batticaloa)
            ['bus_code' => 'EP-NB-4812', 'route' => '48', 'direction' => 'Toward Batticaloa', 'nearest_landmark' => 'Polonnaruwa', 'crowd_level' => 'medium', 'lat' => 7.9403, 'lng' => 81.0188, 'conf' => 0.86, 'eta' => 52, 'mins' => 5],
            // Route 99 (Colombo -> Badulla)
            ['bus_code' => 'UP-NC-9904', 'route' => '99', 'direction' => 'Toward Badulla', 'nearest_landmark' => 'Haputale', 'crowd_level' => 'high', 'lat' => 6.7658, 'lng' => 80.9510, 'conf' => 0.89, 'eta' => 22, 'mins' => 2],
        ];

        foreach ($activeBuses as $bus) {
            $route = $routesByNumber[$bus['route']] ?? null;
            if (! $route) {
                continue;
            }
            ActiveBus::updateOrCreate(
                ['bus_code' => $bus['bus_code']],
                [
                    'bus_route_id' => $route->id,
                    'direction' => $bus['direction'],
                    'nearest_landmark' => $bus['nearest_landmark'],
                    'crowd_level' => $bus['crowd_level'],
                    'data_source' => 'BASELINE_SCHEDULE',
                    'predicted_lat' => $bus['lat'],
                    'predicted_lng' => $bus['lng'],
                    'confidence' => $bus['conf'],
                    'eta_next_stop_minutes' => $bus['eta'],
                    'last_reported_at' => now()->subMinutes($bus['mins']),
                ]
            );
        }

        if (CommuterReport::count() === 0) {
            CommuterReport::create([
                'bus_route_id' => $routesByNumber['138']->id,
                'route_number' => '138',
                'modality' => 'voice',
                'raw_input' => '138 bus ekak dan Maharagama pass kara Pettah paththata, katenna senaga',
                'detected_destination' => 'Pettah',
                'nearest_landmark' => 'Maharagama',
                'crowd_level' => 'overcrowded',
                'confidence' => 0.92,
                'privacy_shield_applied' => false,
                'privacy_mask_count' => 0,
                'agent_pipeline_json' => ['multimodal_extractor_agent', 'osrm_predictor_agent'],
                'predicted_lat' => 6.8473,
                'predicted_lng' => 79.9265,
            ]);

            CommuterReport::create([
                'bus_route_id' => $routesByNumber['01']->id,
                'route_number' => '01',
                'modality' => 'camera_scan',
                'raw_input' => 'Ves Privacy Shield scan — Route 01 Kandy intercity bus at Kegalle',
                'detected_destination' => 'Kandy',
                'nearest_landmark' => 'Kegalle',
                'crowd_level' => 'medium',
                'confidence' => 0.90,
                'privacy_shield_applied' => true,
                'privacy_mask_count' => 3,
                'agent_pipeline_json' => ['multimodal_extractor_agent', 'osrm_predictor_agent'],
                'predicted_lat' => 7.2513,
                'predicted_lng' => 80.3464,
            ]);

            CommuterReport::create([
                'bus_route_id' => $routesByNumber['87']->id,
                'route_number' => '87',
                'modality' => 'text',
                'raw_input' => '87 Jaffna express passed Vavuniya with plenty of seats',
                'detected_destination' => 'Jaffna',
                'nearest_landmark' => 'Vavuniya',
                'crowd_level' => 'low',
                'confidence' => 0.90,
                'privacy_shield_applied' => false,
                'privacy_mask_count' => 0,
                'agent_pipeline_json' => ['multimodal_extractor_agent', 'osrm_predictor_agent'],
                'predicted_lat' => 8.7514,
                'predicted_lng' => 80.4971,
            ]);
        }
    }

    private function seedStops(BusRoute $route, array $stops): void
    {
        foreach ($stops as $idx => $stop) {
            BusStop::updateOrCreate(
                [
                    'bus_route_id' => $route->id,
                    'name' => $stop['name'],
                ],
                [
                    'name_si' => $stop['name_si'],
                    'sequence_order' => $idx + 1,
                    'lat' => $stop['lat'],
                    'lng' => $stop['lng'],
                    'aliases_json' => $stop['aliases'],
                ]
            );
        }
    }
}
