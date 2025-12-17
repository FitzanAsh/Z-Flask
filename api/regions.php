<?php
/**
 * Indonesian Regions Data API
 * Returns provinces, cities, and districts for cascading dropdowns
 */

header('Content-Type: application/json');

// Static data for Indonesian regions (simplified, common provinces)
$regions = [
    'provinces' => [
        ['id' => 11, 'name' => 'Aceh'],
        ['id' => 12, 'name' => 'Sumatera Utara'],
        ['id' => 13, 'name' => 'Sumatera Barat'],
        ['id' => 14, 'name' => 'Riau'],
        ['id' => 15, 'name' => 'Jambi'],
        ['id' => 16, 'name' => 'Sumatera Selatan'],
        ['id' => 17, 'name' => 'Bengkulu'],
        ['id' => 18, 'name' => 'Lampung'],
        ['id' => 19, 'name' => 'Kepulauan Bangka Belitung'],
        ['id' => 21, 'name' => 'Kepulauan Riau'],
        ['id' => 31, 'name' => 'DKI Jakarta'],
        ['id' => 32, 'name' => 'Jawa Barat'],
        ['id' => 33, 'name' => 'Jawa Tengah'],
        ['id' => 34, 'name' => 'DI Yogyakarta'],
        ['id' => 35, 'name' => 'Jawa Timur'],
        ['id' => 36, 'name' => 'Banten'],
        ['id' => 51, 'name' => 'Bali'],
        ['id' => 52, 'name' => 'Nusa Tenggara Barat'],
        ['id' => 53, 'name' => 'Nusa Tenggara Timur'],
        ['id' => 61, 'name' => 'Kalimantan Barat'],
        ['id' => 62, 'name' => 'Kalimantan Tengah'],
        ['id' => 63, 'name' => 'Kalimantan Selatan'],
        ['id' => 64, 'name' => 'Kalimantan Timur'],
        ['id' => 65, 'name' => 'Kalimantan Utara'],
        ['id' => 71, 'name' => 'Sulawesi Utara'],
        ['id' => 72, 'name' => 'Sulawesi Tengah'],
        ['id' => 73, 'name' => 'Sulawesi Selatan'],
        ['id' => 74, 'name' => 'Sulawesi Tenggara'],
        ['id' => 75, 'name' => 'Gorontalo'],
        ['id' => 76, 'name' => 'Sulawesi Barat'],
        ['id' => 81, 'name' => 'Maluku'],
        ['id' => 82, 'name' => 'Maluku Utara'],
        ['id' => 91, 'name' => 'Papua Barat'],
        ['id' => 94, 'name' => 'Papua'],
    ],
    
    'cities' => [
        // Aceh (11)
        11 => [
            ['id' => 1101, 'name' => 'Kabupaten Aceh Selatan'],
            ['id' => 1102, 'name' => 'Kabupaten Aceh Tenggara'],
            ['id' => 1103, 'name' => 'Kabupaten Aceh Timur'],
            ['id' => 1104, 'name' => 'Kabupaten Aceh Tengah'],
            ['id' => 1105, 'name' => 'Kabupaten Aceh Barat'],
            ['id' => 1106, 'name' => 'Kabupaten Aceh Besar'],
            ['id' => 1107, 'name' => 'Kabupaten Pidie'],
            ['id' => 1171, 'name' => 'Kota Banda Aceh'],
            ['id' => 1172, 'name' => 'Kota Sabang'],
            ['id' => 1173, 'name' => 'Kota Lhokseumawe'],
            ['id' => 1174, 'name' => 'Kota Langsa'],
        ],
        // Sumatera Utara (12)
        12 => [
            ['id' => 1201, 'name' => 'Kabupaten Nias'],
            ['id' => 1202, 'name' => 'Kabupaten Mandailing Natal'],
            ['id' => 1203, 'name' => 'Kabupaten Tapanuli Selatan'],
            ['id' => 1204, 'name' => 'Kabupaten Tapanuli Tengah'],
            ['id' => 1205, 'name' => 'Kabupaten Tapanuli Utara'],
            ['id' => 1206, 'name' => 'Kabupaten Toba Samosir'],
            ['id' => 1207, 'name' => 'Kabupaten Labuhan Batu'],
            ['id' => 1208, 'name' => 'Kabupaten Asahan'],
            ['id' => 1209, 'name' => 'Kabupaten Simalungun'],
            ['id' => 1210, 'name' => 'Kabupaten Dairi'],
            ['id' => 1211, 'name' => 'Kabupaten Karo'],
            ['id' => 1212, 'name' => 'Kabupaten Deli Serdang'],
            ['id' => 1213, 'name' => 'Kabupaten Langkat'],
            ['id' => 1271, 'name' => 'Kota Medan'],
            ['id' => 1272, 'name' => 'Kota Binjai'],
            ['id' => 1273, 'name' => 'Kota Tebing Tinggi'],
            ['id' => 1274, 'name' => 'Kota Pematang Siantar'],
            ['id' => 1275, 'name' => 'Kota Tanjung Balai'],
            ['id' => 1276, 'name' => 'Kota Sibolga'],
            ['id' => 1277, 'name' => 'Kota Padang Sidempuan'],
        ],
        // Sumatera Barat (13)
        13 => [
            ['id' => 1301, 'name' => 'Kabupaten Pesisir Selatan'],
            ['id' => 1302, 'name' => 'Kabupaten Solok'],
            ['id' => 1303, 'name' => 'Kabupaten Sijunjung'],
            ['id' => 1304, 'name' => 'Kabupaten Tanah Datar'],
            ['id' => 1305, 'name' => 'Kabupaten Padang Pariaman'],
            ['id' => 1306, 'name' => 'Kabupaten Agam'],
            ['id' => 1307, 'name' => 'Kabupaten Lima Puluh Kota'],
            ['id' => 1308, 'name' => 'Kabupaten Pasaman'],
            ['id' => 1371, 'name' => 'Kota Padang'],
            ['id' => 1372, 'name' => 'Kota Solok'],
            ['id' => 1373, 'name' => 'Kota Sawahlunto'],
            ['id' => 1374, 'name' => 'Kota Padang Panjang'],
            ['id' => 1375, 'name' => 'Kota Bukittinggi'],
            ['id' => 1376, 'name' => 'Kota Payakumbuh'],
        ],
        // Riau (14)
        14 => [
            ['id' => 1401, 'name' => 'Kabupaten Kuantan Singingi'],
            ['id' => 1402, 'name' => 'Kabupaten Indragiri Hulu'],
            ['id' => 1403, 'name' => 'Kabupaten Indragiri Hilir'],
            ['id' => 1404, 'name' => 'Kabupaten Pelalawan'],
            ['id' => 1405, 'name' => 'Kabupaten Siak'],
            ['id' => 1406, 'name' => 'Kabupaten Kampar'],
            ['id' => 1407, 'name' => 'Kabupaten Rokan Hulu'],
            ['id' => 1408, 'name' => 'Kabupaten Rokan Hilir'],
            ['id' => 1409, 'name' => 'Kabupaten Bengkalis'],
            ['id' => 1471, 'name' => 'Kota Pekanbaru'],
            ['id' => 1472, 'name' => 'Kota Dumai'],
        ],
        // Jambi (15)
        15 => [
            ['id' => 1501, 'name' => 'Kabupaten Kerinci'],
            ['id' => 1502, 'name' => 'Kabupaten Merangin'],
            ['id' => 1503, 'name' => 'Kabupaten Sarolangun'],
            ['id' => 1504, 'name' => 'Kabupaten Batang Hari'],
            ['id' => 1505, 'name' => 'Kabupaten Muaro Jambi'],
            ['id' => 1506, 'name' => 'Kabupaten Tanjung Jabung Timur'],
            ['id' => 1507, 'name' => 'Kabupaten Tanjung Jabung Barat'],
            ['id' => 1508, 'name' => 'Kabupaten Tebo'],
            ['id' => 1509, 'name' => 'Kabupaten Bungo'],
            ['id' => 1571, 'name' => 'Kota Jambi'],
            ['id' => 1572, 'name' => 'Kota Sungai Penuh'],
        ],
        // Sumatera Selatan (16)
        16 => [
            ['id' => 1601, 'name' => 'Kabupaten Ogan Komering Ulu'],
            ['id' => 1602, 'name' => 'Kabupaten Ogan Komering Ilir'],
            ['id' => 1603, 'name' => 'Kabupaten Muara Enim'],
            ['id' => 1604, 'name' => 'Kabupaten Lahat'],
            ['id' => 1605, 'name' => 'Kabupaten Musi Rawas'],
            ['id' => 1606, 'name' => 'Kabupaten Musi Banyuasin'],
            ['id' => 1607, 'name' => 'Kabupaten Banyuasin'],
            ['id' => 1671, 'name' => 'Kota Palembang'],
            ['id' => 1672, 'name' => 'Kota Prabumulih'],
            ['id' => 1673, 'name' => 'Kota Pagar Alam'],
            ['id' => 1674, 'name' => 'Kota Lubuk Linggau'],
        ],
        // Bengkulu (17)
        17 => [
            ['id' => 1701, 'name' => 'Kabupaten Bengkulu Selatan'],
            ['id' => 1702, 'name' => 'Kabupaten Rejang Lebong'],
            ['id' => 1703, 'name' => 'Kabupaten Bengkulu Utara'],
            ['id' => 1704, 'name' => 'Kabupaten Kaur'],
            ['id' => 1705, 'name' => 'Kabupaten Seluma'],
            ['id' => 1706, 'name' => 'Kabupaten Mukomuko'],
            ['id' => 1707, 'name' => 'Kabupaten Lebong'],
            ['id' => 1708, 'name' => 'Kabupaten Kepahiang'],
            ['id' => 1771, 'name' => 'Kota Bengkulu'],
        ],
        // Lampung (18)
        18 => [
            ['id' => 1801, 'name' => 'Kabupaten Lampung Barat'],
            ['id' => 1802, 'name' => 'Kabupaten Tanggamus'],
            ['id' => 1803, 'name' => 'Kabupaten Lampung Selatan'],
            ['id' => 1804, 'name' => 'Kabupaten Lampung Timur'],
            ['id' => 1805, 'name' => 'Kabupaten Lampung Tengah'],
            ['id' => 1806, 'name' => 'Kabupaten Lampung Utara'],
            ['id' => 1807, 'name' => 'Kabupaten Way Kanan'],
            ['id' => 1808, 'name' => 'Kabupaten Tulang Bawang'],
            ['id' => 1809, 'name' => 'Kabupaten Pesawaran'],
            ['id' => 1810, 'name' => 'Kabupaten Pringsewu'],
            ['id' => 1811, 'name' => 'Kabupaten Mesuji'],
            ['id' => 1871, 'name' => 'Kota Bandar Lampung'],
            ['id' => 1872, 'name' => 'Kota Metro'],
        ],
        // DKI Jakarta (31)
        31 => [
            ['id' => 3101, 'name' => 'Kepulauan Seribu'],
            ['id' => 3171, 'name' => 'Jakarta Selatan'],
            ['id' => 3172, 'name' => 'Jakarta Timur'],
            ['id' => 3173, 'name' => 'Jakarta Pusat'],
            ['id' => 3174, 'name' => 'Jakarta Barat'],
            ['id' => 3175, 'name' => 'Jakarta Utara'],
        ],
        // Jawa Barat (32)
        32 => [
            ['id' => 3201, 'name' => 'Kabupaten Bogor'],
            ['id' => 3202, 'name' => 'Kabupaten Sukabumi'],
            ['id' => 3203, 'name' => 'Kabupaten Cianjur'],
            ['id' => 3204, 'name' => 'Kabupaten Bandung'],
            ['id' => 3205, 'name' => 'Kabupaten Garut'],
            ['id' => 3206, 'name' => 'Kabupaten Tasikmalaya'],
            ['id' => 3207, 'name' => 'Kabupaten Ciamis'],
            ['id' => 3208, 'name' => 'Kabupaten Kuningan'],
            ['id' => 3209, 'name' => 'Kabupaten Cirebon'],
            ['id' => 3210, 'name' => 'Kabupaten Majalengka'],
            ['id' => 3211, 'name' => 'Kabupaten Sumedang'],
            ['id' => 3212, 'name' => 'Kabupaten Indramayu'],
            ['id' => 3213, 'name' => 'Kabupaten Subang'],
            ['id' => 3214, 'name' => 'Kabupaten Purwakarta'],
            ['id' => 3215, 'name' => 'Kabupaten Karawang'],
            ['id' => 3216, 'name' => 'Kabupaten Bekasi'],
            ['id' => 3271, 'name' => 'Kota Bogor'],
            ['id' => 3272, 'name' => 'Kota Sukabumi'],
            ['id' => 3273, 'name' => 'Kota Bandung'],
            ['id' => 3274, 'name' => 'Kota Cirebon'],
            ['id' => 3275, 'name' => 'Kota Bekasi'],
            ['id' => 3276, 'name' => 'Kota Depok'],
            ['id' => 3277, 'name' => 'Kota Cimahi'],
            ['id' => 3278, 'name' => 'Kota Tasikmalaya'],
            ['id' => 3279, 'name' => 'Kota Banjar'],
        ],
        // Jawa Tengah (33)
        33 => [
            ['id' => 3301, 'name' => 'Kabupaten Cilacap'],
            ['id' => 3302, 'name' => 'Kabupaten Banyumas'],
            ['id' => 3303, 'name' => 'Kabupaten Purbalingga'],
            ['id' => 3304, 'name' => 'Kabupaten Banjarnegara'],
            ['id' => 3305, 'name' => 'Kabupaten Kebumen'],
            ['id' => 3306, 'name' => 'Kabupaten Purworejo'],
            ['id' => 3307, 'name' => 'Kabupaten Wonosobo'],
            ['id' => 3308, 'name' => 'Kabupaten Magelang'],
            ['id' => 3309, 'name' => 'Kabupaten Boyolali'],
            ['id' => 3310, 'name' => 'Kabupaten Klaten'],
            ['id' => 3311, 'name' => 'Kabupaten Sukoharjo'],
            ['id' => 3312, 'name' => 'Kabupaten Wonogiri'],
            ['id' => 3313, 'name' => 'Kabupaten Karanganyar'],
            ['id' => 3314, 'name' => 'Kabupaten Sragen'],
            ['id' => 3315, 'name' => 'Kabupaten Grobogan'],
            ['id' => 3316, 'name' => 'Kabupaten Blora'],
            ['id' => 3317, 'name' => 'Kabupaten Rembang'],
            ['id' => 3318, 'name' => 'Kabupaten Pati'],
            ['id' => 3319, 'name' => 'Kabupaten Kudus'],
            ['id' => 3320, 'name' => 'Kabupaten Jepara'],
            ['id' => 3321, 'name' => 'Kabupaten Demak'],
            ['id' => 3322, 'name' => 'Kabupaten Semarang'],
            ['id' => 3323, 'name' => 'Kabupaten Temanggung'],
            ['id' => 3324, 'name' => 'Kabupaten Kendal'],
            ['id' => 3325, 'name' => 'Kabupaten Batang'],
            ['id' => 3326, 'name' => 'Kabupaten Pekalongan'],
            ['id' => 3327, 'name' => 'Kabupaten Pemalang'],
            ['id' => 3328, 'name' => 'Kabupaten Tegal'],
            ['id' => 3329, 'name' => 'Kabupaten Brebes'],
            ['id' => 3371, 'name' => 'Kota Magelang'],
            ['id' => 3372, 'name' => 'Kota Surakarta'],
            ['id' => 3373, 'name' => 'Kota Salatiga'],
            ['id' => 3374, 'name' => 'Kota Semarang'],
            ['id' => 3375, 'name' => 'Kota Pekalongan'],
            ['id' => 3376, 'name' => 'Kota Tegal'],
        ],
        // DI Yogyakarta (34)
        34 => [
            ['id' => 3401, 'name' => 'Kabupaten Kulon Progo'],
            ['id' => 3402, 'name' => 'Kabupaten Bantul'],
            ['id' => 3403, 'name' => 'Kabupaten Gunung Kidul'],
            ['id' => 3404, 'name' => 'Kabupaten Sleman'],
            ['id' => 3471, 'name' => 'Kota Yogyakarta'],
        ],
        // Jawa Timur (35)
        35 => [
            ['id' => 3501, 'name' => 'Kabupaten Pacitan'],
            ['id' => 3502, 'name' => 'Kabupaten Ponorogo'],
            ['id' => 3503, 'name' => 'Kabupaten Trenggalek'],
            ['id' => 3504, 'name' => 'Kabupaten Tulungagung'],
            ['id' => 3505, 'name' => 'Kabupaten Blitar'],
            ['id' => 3506, 'name' => 'Kabupaten Kediri'],
            ['id' => 3507, 'name' => 'Kabupaten Malang'],
            ['id' => 3508, 'name' => 'Kabupaten Lumajang'],
            ['id' => 3509, 'name' => 'Kabupaten Jember'],
            ['id' => 3510, 'name' => 'Kabupaten Banyuwangi'],
            ['id' => 3511, 'name' => 'Kabupaten Bondowoso'],
            ['id' => 3512, 'name' => 'Kabupaten Situbondo'],
            ['id' => 3513, 'name' => 'Kabupaten Probolinggo'],
            ['id' => 3514, 'name' => 'Kabupaten Pasuruan'],
            ['id' => 3515, 'name' => 'Kabupaten Sidoarjo'],
            ['id' => 3516, 'name' => 'Kabupaten Mojokerto'],
            ['id' => 3517, 'name' => 'Kabupaten Jombang'],
            ['id' => 3518, 'name' => 'Kabupaten Nganjuk'],
            ['id' => 3519, 'name' => 'Kabupaten Madiun'],
            ['id' => 3520, 'name' => 'Kabupaten Magetan'],
            ['id' => 3521, 'name' => 'Kabupaten Ngawi'],
            ['id' => 3522, 'name' => 'Kabupaten Bojonegoro'],
            ['id' => 3523, 'name' => 'Kabupaten Tuban'],
            ['id' => 3524, 'name' => 'Kabupaten Lamongan'],
            ['id' => 3525, 'name' => 'Kabupaten Gresik'],
            ['id' => 3526, 'name' => 'Kabupaten Bangkalan'],
            ['id' => 3527, 'name' => 'Kabupaten Sampang'],
            ['id' => 3528, 'name' => 'Kabupaten Pamekasan'],
            ['id' => 3529, 'name' => 'Kabupaten Sumenep'],
            ['id' => 3571, 'name' => 'Kota Kediri'],
            ['id' => 3572, 'name' => 'Kota Blitar'],
            ['id' => 3573, 'name' => 'Kota Malang'],
            ['id' => 3574, 'name' => 'Kota Probolinggo'],
            ['id' => 3575, 'name' => 'Kota Pasuruan'],
            ['id' => 3576, 'name' => 'Kota Mojokerto'],
            ['id' => 3577, 'name' => 'Kota Madiun'],
            ['id' => 3578, 'name' => 'Kota Surabaya'],
            ['id' => 3579, 'name' => 'Kota Batu'],
        ],
        // Bali (51)
        51 => [
            ['id' => 5101, 'name' => 'Kabupaten Jembrana'],
            ['id' => 5102, 'name' => 'Kabupaten Tabanan'],
            ['id' => 5103, 'name' => 'Kabupaten Badung'],
            ['id' => 5104, 'name' => 'Kabupaten Gianyar'],
            ['id' => 5105, 'name' => 'Kabupaten Klungkung'],
            ['id' => 5106, 'name' => 'Kabupaten Bangli'],
            ['id' => 5107, 'name' => 'Kabupaten Karangasem'],
            ['id' => 5108, 'name' => 'Kabupaten Buleleng'],
            ['id' => 5171, 'name' => 'Kota Denpasar'],
        ],
        // Banten (36)
        36 => [
            ['id' => 3601, 'name' => 'Kabupaten Pandeglang'],
            ['id' => 3602, 'name' => 'Kabupaten Lebak'],
            ['id' => 3603, 'name' => 'Kabupaten Tangerang'],
            ['id' => 3604, 'name' => 'Kabupaten Serang'],
            ['id' => 3671, 'name' => 'Kota Tangerang'],
            ['id' => 3672, 'name' => 'Kota Cilegon'],
            ['id' => 3673, 'name' => 'Kota Serang'],
            ['id' => 3674, 'name' => 'Kota Tangerang Selatan'],
        ],
    ],
    
    'districts' => [
        // Kota Medan (1271)
        1271 => [
            ['id' => 127101, 'name' => 'Medan Tuntungan'],
            ['id' => 127102, 'name' => 'Medan Johor'],
            ['id' => 127103, 'name' => 'Medan Amplas'],
            ['id' => 127104, 'name' => 'Medan Denai'],
            ['id' => 127105, 'name' => 'Medan Area'],
            ['id' => 127106, 'name' => 'Medan Kota'],
            ['id' => 127107, 'name' => 'Medan Maimun'],
            ['id' => 127108, 'name' => 'Medan Polonia'],
            ['id' => 127109, 'name' => 'Medan Baru'],
            ['id' => 127110, 'name' => 'Medan Selayang'],
            ['id' => 127111, 'name' => 'Medan Sunggal'],
            ['id' => 127112, 'name' => 'Medan Helvetia'],
            ['id' => 127113, 'name' => 'Medan Petisah'],
            ['id' => 127114, 'name' => 'Medan Barat'],
            ['id' => 127115, 'name' => 'Medan Timur'],
            ['id' => 127116, 'name' => 'Medan Perjuangan'],
            ['id' => 127117, 'name' => 'Medan Tembung'],
            ['id' => 127118, 'name' => 'Medan Deli'],
            ['id' => 127119, 'name' => 'Medan Labuhan'],
            ['id' => 127120, 'name' => 'Medan Marelan'],
            ['id' => 127121, 'name' => 'Medan Belawan'],
        ],
        // Jakarta Selatan (3171)
        3171 => [
            ['id' => 317101, 'name' => 'Jagakarsa'],
            ['id' => 317102, 'name' => 'Pasar Minggu'],
            ['id' => 317103, 'name' => 'Cilandak'],
            ['id' => 317104, 'name' => 'Pesanggrahan'],
            ['id' => 317105, 'name' => 'Kebayoran Lama'],
            ['id' => 317106, 'name' => 'Kebayoran Baru'],
            ['id' => 317107, 'name' => 'Mampang Prapatan'],
            ['id' => 317108, 'name' => 'Pancoran'],
            ['id' => 317109, 'name' => 'Tebet'],
            ['id' => 317110, 'name' => 'Setiabudi'],
        ],
        // Jakarta Pusat (3173)
        3173 => [
            ['id' => 317301, 'name' => 'Tanah Abang'],
            ['id' => 317302, 'name' => 'Menteng'],
            ['id' => 317303, 'name' => 'Senen'],
            ['id' => 317304, 'name' => 'Johar Baru'],
            ['id' => 317305, 'name' => 'Cempaka Putih'],
            ['id' => 317306, 'name' => 'Kemayoran'],
            ['id' => 317307, 'name' => 'Sawah Besar'],
            ['id' => 317308, 'name' => 'Gambir'],
        ],
        // Kota Bandung (3273)
        3273 => [
            ['id' => 327301, 'name' => 'Bandung Kulon'],
            ['id' => 327302, 'name' => 'Babakan Ciparay'],
            ['id' => 327303, 'name' => 'Bojongloa Kaler'],
            ['id' => 327304, 'name' => 'Bojongloa Kidul'],
            ['id' => 327305, 'name' => 'Astana Anyar'],
            ['id' => 327306, 'name' => 'Regol'],
            ['id' => 327307, 'name' => 'Lengkong'],
            ['id' => 327308, 'name' => 'Bandung Kidul'],
            ['id' => 327309, 'name' => 'Buah Batu'],
            ['id' => 327310, 'name' => 'Rancasari'],
            ['id' => 327311, 'name' => 'Gedebage'],
            ['id' => 327312, 'name' => 'Cibiru'],
            ['id' => 327313, 'name' => 'Panyileukan'],
            ['id' => 327314, 'name' => 'Ujung Berung'],
            ['id' => 327315, 'name' => 'Cinambo'],
            ['id' => 327316, 'name' => 'Arcamanik'],
            ['id' => 327317, 'name' => 'Antapani'],
            ['id' => 327318, 'name' => 'Mandalajati'],
            ['id' => 327319, 'name' => 'Kiaracondong'],
            ['id' => 327320, 'name' => 'Batununggal'],
            ['id' => 327321, 'name' => 'Sumur Bandung'],
            ['id' => 327322, 'name' => 'Andir'],
            ['id' => 327323, 'name' => 'Cicendo'],
            ['id' => 327324, 'name' => 'Bandung Wetan'],
            ['id' => 327325, 'name' => 'Cibeunying Kidul'],
            ['id' => 327326, 'name' => 'Cibeunying Kaler'],
            ['id' => 327327, 'name' => 'Coblong'],
            ['id' => 327328, 'name' => 'Sukajadi'],
            ['id' => 327329, 'name' => 'Sukasari'],
            ['id' => 327330, 'name' => 'Cidadap'],
        ],
        // Kota Surabaya (3578)
        3578 => [
            ['id' => 357801, 'name' => 'Karang Pilang'],
            ['id' => 357802, 'name' => 'Wonocolo'],
            ['id' => 357803, 'name' => 'Rungkut'],
            ['id' => 357804, 'name' => 'Wonokromo'],
            ['id' => 357805, 'name' => 'Tegalsari'],
            ['id' => 357806, 'name' => 'Sawahan'],
            ['id' => 357807, 'name' => 'Genteng'],
            ['id' => 357808, 'name' => 'Gubeng'],
            ['id' => 357809, 'name' => 'Sukolilo'],
            ['id' => 357810, 'name' => 'Tambaksari'],
            ['id' => 357811, 'name' => 'Simokerto'],
            ['id' => 357812, 'name' => 'Pabean Cantikan'],
            ['id' => 357813, 'name' => 'Bubutan'],
            ['id' => 357814, 'name' => 'Tandes'],
            ['id' => 357815, 'name' => 'Krembangan'],
            ['id' => 357816, 'name' => 'Semampir'],
            ['id' => 357817, 'name' => 'Kenjeran'],
            ['id' => 357818, 'name' => 'Bulak'],
            ['id' => 357819, 'name' => 'Jambangan'],
            ['id' => 357820, 'name' => 'Gayungan'],
            ['id' => 357821, 'name' => 'Dukuh Pakis'],
            ['id' => 357822, 'name' => 'Wiyung'],
            ['id' => 357823, 'name' => 'Lakarsantri'],
            ['id' => 357824, 'name' => 'Sambikerep'],
            ['id' => 357825, 'name' => 'Sukomanunggal'],
            ['id' => 357826, 'name' => 'Asemrowo'],
            ['id' => 357827, 'name' => 'Benowo'],
            ['id' => 357828, 'name' => 'Pakal'],
            ['id' => 357829, 'name' => 'Tenggilis Mejoyo'],
            ['id' => 357830, 'name' => 'Gunung Anyar'],
            ['id' => 357831, 'name' => 'Mulyorejo'],
        ],
    ],
    
    'kelurahan' => [
        // Medan Deli (127118)
        127118 => [
            ['id' => 12711801, 'name' => 'Mabar', 'lat' => 3.6245, 'lng' => 98.6833, 'postal_code' => '20241'],
            ['id' => 12711802, 'name' => 'Mabar Hilir', 'lat' => 3.6278, 'lng' => 98.6912, 'postal_code' => '20242'],
            ['id' => 12711803, 'name' => 'Tanjung Mulia', 'lat' => 3.6356, 'lng' => 98.6789, 'postal_code' => '20241'],
            ['id' => 12711804, 'name' => 'Tanjung Mulia Hilir', 'lat' => 3.6412, 'lng' => 98.6856, 'postal_code' => '20242'],
            ['id' => 12711805, 'name' => 'Kota Bangun', 'lat' => 3.6189, 'lng' => 98.6745, 'postal_code' => '20243'],
            ['id' => 12711806, 'name' => 'Pekan Labuhan', 'lat' => 3.6123, 'lng' => 98.6678, 'postal_code' => '20253'],
        ],
        // Medan Timur (127115)
        127115 => [
            ['id' => 12711501, 'name' => 'Glugur Darat I', 'lat' => 3.5912, 'lng' => 98.6889, 'postal_code' => '20238'],
            ['id' => 12711502, 'name' => 'Glugur Darat II', 'lat' => 3.5945, 'lng' => 98.6923, 'postal_code' => '20238'],
            ['id' => 12711503, 'name' => 'Durian', 'lat' => 3.5878, 'lng' => 98.6856, 'postal_code' => '20235'],
            ['id' => 12711504, 'name' => 'Gang Buntu', 'lat' => 3.5834, 'lng' => 98.6812, 'postal_code' => '20235'],
            ['id' => 12711505, 'name' => 'Pulo Brayan Darat I', 'lat' => 3.5967, 'lng' => 98.6967, 'postal_code' => '20239'],
            ['id' => 12711506, 'name' => 'Pulo Brayan Darat II', 'lat' => 3.5989, 'lng' => 98.7001, 'postal_code' => '20239'],
            ['id' => 12711507, 'name' => 'Pulo Brayan Bengkel', 'lat' => 3.6012, 'lng' => 98.7034, 'postal_code' => '20239'],
            ['id' => 12711508, 'name' => 'Pulo Brayan Bengkel Baru', 'lat' => 3.6045, 'lng' => 98.7067, 'postal_code' => '20239'],
            ['id' => 12711509, 'name' => 'Sidodadi', 'lat' => 3.5801, 'lng' => 98.6778, 'postal_code' => '20236'],
            ['id' => 12711510, 'name' => 'Perintis', 'lat' => 3.5756, 'lng' => 98.6734, 'postal_code' => '20236'],
            ['id' => 12711511, 'name' => 'Gaharu', 'lat' => 3.5712, 'lng' => 98.6689, 'postal_code' => '20235'],
        ],
        // Medan Kota (127106)
        127106 => [
            ['id' => 12710601, 'name' => 'Teladan Barat', 'lat' => 3.5734, 'lng' => 98.6812, 'postal_code' => '20214'],
            ['id' => 12710602, 'name' => 'Teladan Timur', 'lat' => 3.5756, 'lng' => 98.6856, 'postal_code' => '20214'],
            ['id' => 12710603, 'name' => 'Pasar Baru', 'lat' => 3.5845, 'lng' => 98.6789, 'postal_code' => '20212'],
            ['id' => 12710604, 'name' => 'Mesjid', 'lat' => 3.5812, 'lng' => 98.6756, 'postal_code' => '20211'],
            ['id' => 12710605, 'name' => 'Pusat Pasar', 'lat' => 3.5789, 'lng' => 98.6723, 'postal_code' => '20212'],
            ['id' => 12710606, 'name' => 'Pandau Hilir', 'lat' => 3.5867, 'lng' => 98.6823, 'postal_code' => '20212'],
            ['id' => 12710607, 'name' => 'Pusat Pasar Timur', 'lat' => 3.5801, 'lng' => 98.6745, 'postal_code' => '20212'],
            ['id' => 12710608, 'name' => 'Sei Rengas Permata', 'lat' => 3.5889, 'lng' => 98.6867, 'postal_code' => '20213'],
            ['id' => 12710609, 'name' => 'Sei Rengas II', 'lat' => 3.5912, 'lng' => 98.6901, 'postal_code' => '20213'],
            ['id' => 12710610, 'name' => 'Pulo Brayan Kota', 'lat' => 3.5934, 'lng' => 98.6934, 'postal_code' => '20215'],
            ['id' => 12710611, 'name' => 'Sudirejo I', 'lat' => 3.5678, 'lng' => 98.6789, 'postal_code' => '20217'],
            ['id' => 12710612, 'name' => 'Sudirejo II', 'lat' => 3.5656, 'lng' => 98.6756, 'postal_code' => '20217'],
        ],
        // Jakarta Selatan - Tebet (317109)
        317109 => [
            ['id' => 31710901, 'name' => 'Tebet Barat', 'lat' => -6.2312, 'lng' => 106.8456, 'postal_code' => '12810'],
            ['id' => 31710902, 'name' => 'Tebet Timur', 'lat' => -6.2289, 'lng' => 106.8512, 'postal_code' => '12820'],
            ['id' => 31710903, 'name' => 'Kebon Baru', 'lat' => -6.2345, 'lng' => 106.8489, 'postal_code' => '12830'],
            ['id' => 31710904, 'name' => 'Bukit Duri', 'lat' => -6.2267, 'lng' => 106.8534, 'postal_code' => '12840'],
            ['id' => 31710905, 'name' => 'Manggarai', 'lat' => -6.2201, 'lng' => 106.8567, 'postal_code' => '12850'],
            ['id' => 31710906, 'name' => 'Manggarai Selatan', 'lat' => -6.2234, 'lng' => 106.8545, 'postal_code' => '12860'],
            ['id' => 31710907, 'name' => 'Menteng Dalam', 'lat' => -6.2178, 'lng' => 106.8601, 'postal_code' => '12870'],
        ],
    ]
];

$action = $_GET['action'] ?? 'provinces';
$province_id = isset($_GET['province_id']) ? (int)$_GET['province_id'] : null;
$city_id = isset($_GET['city_id']) ? (int)$_GET['city_id'] : null;
$district_id = isset($_GET['district_id']) ? (int)$_GET['district_id'] : null;

switch ($action) {
    case 'provinces':
        echo json_encode(['success' => true, 'data' => $regions['provinces']]);
        break;
        
    case 'cities':
        if ($province_id && isset($regions['cities'][$province_id])) {
            echo json_encode(['success' => true, 'data' => $regions['cities'][$province_id]]);
        } else {
            echo json_encode(['success' => true, 'data' => []]);
        }
        break;
        
    case 'districts':
        if ($city_id && isset($regions['districts'][$city_id])) {
            echo json_encode(['success' => true, 'data' => $regions['districts'][$city_id]]);
        } else {
            echo json_encode(['success' => true, 'data' => []]);
        }
        break;
        
    case 'kelurahan':
        if ($district_id && isset($regions['kelurahan'][$district_id])) {
            echo json_encode(['success' => true, 'data' => $regions['kelurahan'][$district_id]]);
        } else {
            echo json_encode(['success' => true, 'data' => []]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
