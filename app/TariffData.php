<?php
/** Data awal tarif. Sumber: telkomsel.com/indihome/telepon, dibaca 29 Desember 2026. Setelah terpasang, ubah lewat menu Tarif Telepon. */
class TariffData
{
    /** jenis, hari, km dari (eksklusif), km sampai, jam dari, jam sampai, detik per pulsa, harga, satuan harga, catatan */
    public const RULES = [
        ['lokal', 'semua', 0, 20, '00:00', '06:00', 180, 250, 'pulsa', null],
        ['lokal', 'semua', 0, 20, '06:00', '18:00', 120, 300, 'pulsa', null],
        ['lokal', 'semua', 0, 20, '18:00', '24:00', 180, 250, 'pulsa', null],
        ['lokal', 'semua', 20, null, '00:00', '06:00', 120, 250, 'pulsa', null],
        ['lokal', 'semua', 20, null, '06:00', '18:00', 90, 300, 'pulsa', null],
        ['lokal', 'semua', 20, null, '18:00', '24:00', 120, 250, 'pulsa', null],
        ['sljj', 'semua', 0, 20, '00:00', '07:00', 60, 83, 'menit', null],
        ['sljj', 'semua', 0, 20, '07:00', '22:00', 60, 153, 'menit', null],
        ['sljj', 'semua', 0, 20, '22:00', '24:00', 60, 83, 'menit', null],
        ['sljj', 'semua', 20, 30, '00:00', '07:00', 60, 122, 'menit', null],
        ['sljj', 'semua', 20, 30, '07:00', '22:00', 60, 204, 'menit', null],
        ['sljj', 'semua', 20, 30, '22:00', '24:00', 60, 122, 'menit', null],
        ['sljj', 'kerja', 30, 200, '06:00', '07:00', 6, 800, 'menit', null],
        ['sljj', 'kerja', 30, 200, '07:00', '22:00', 6, 1375, 'menit', null],
        ['sljj', 'kerja', 30, 200, '22:00', '23:00', 6, 800, 'menit', null],
        ['sljj', 'kerja', 30, 200, '23:00', '06:00', 6, 320, 'menit', null],
        ['sljj', 'kerja', 200, 500, '06:00', '07:00', 6, 1137.5, 'menit', null],
        ['sljj', 'kerja', 200, 500, '07:00', '22:00', 6, 2212.5, 'menit', null],
        ['sljj', 'kerja', 200, 500, '22:00', '23:00', 6, 1137.5, 'menit', null],
        ['sljj', 'kerja', 200, 500, '23:00', '06:00', 6, 320, 'menit', null],
        ['sljj', 'kerja', 500, null, '06:00', '07:00', 6, 1412.5, 'menit', null],
        ['sljj', 'kerja', 500, null, '07:00', '22:00', 6, 2625, 'menit', null],
        ['sljj', 'kerja', 500, null, '22:00', '23:00', 6, 1412.5, 'menit', null],
        ['sljj', 'kerja', 500, null, '23:00', '06:00', 6, 320, 'menit', null],
        ['sljj', 'libur', 30, 200, '06:00', '23:00', 6, 800, 'menit', null],
        ['sljj', 'libur', 30, 200, '23:00', '06:00', 6, 320, 'menit', null],
        ['sljj', 'libur', 200, 500, '06:00', '23:00', 6, 1137.5, 'menit', null],
        ['sljj', 'libur', 200, 500, '23:00', '06:00', 6, 320, 'menit', null],
        ['sljj', 'libur', 500, null, '06:00', '23:00', 6, 1412.5, 'menit', null],
        ['sljj', 'libur', 500, null, '23:00', '06:00', 6, 320, 'menit', null],
        ['seluler', 'kerja', 0, 30, '00:00', '06:00', 30, 450, 'menit', null],
        ['seluler', 'kerja', 0, 30, '06:00', '23:00', 30, 669, 'menit', null],
        ['seluler', 'kerja', 0, 30, '23:00', '24:00', 30, 450, 'menit', null],
        ['seluler', 'libur', 0, 30, '00:00', '24:00', 30, 563, 'menit', 'Situs hanya mencantumkan 00.00-06.00; dipakai sepanjang hari'],
        ['seluler', 'kerja', 30, 200, '06:00', '23:00', 30, 2063, 'menit', null],
        ['seluler', 'kerja', 30, 200, '23:00', '06:00', 30, 600, 'menit', null],
        ['seluler', 'kerja', 200, 500, '06:00', '23:00', 30, 2688, 'menit', null],
        ['seluler', 'kerja', 200, 500, '23:00', '06:00', 30, 600, 'menit', null],
        ['seluler', 'kerja', 500, null, '06:00', '23:00', 30, 3263, 'menit', null],
        ['seluler', 'kerja', 500, null, '23:00', '06:00', 30, 600, 'menit', null],
        ['seluler', 'libur', 30, 200, '06:00', '23:00', 30, 1125, 'menit', null],
        ['seluler', 'libur', 30, 200, '23:00', '06:00', 30, 600, 'menit', null],
        ['seluler', 'libur', 200, 500, '06:00', '23:00', 30, 1500, 'menit', null],
        ['seluler', 'libur', 200, 500, '23:00', '06:00', 30, 600, 'menit', null],
        ['seluler', 'libur', 500, null, '06:00', '23:00', 30, 1744, 'menit', null],
        ['seluler', 'libur', 500, null, '23:00', '06:00', 30, 600, 'menit', null],
    ];

    /** Libur nasional menurut SKB 3 Menteri (tanpa cuti bersama). */
    public const HOLIDAYS = [
        '2025-12-25' => 'Hari Raya Natal', '2026-01-01' => 'Tahun Baru 2026', '2026-01-16' => 'Isra Mikraj', '2026-02-17' => 'Tahun Baru Imlek', '2026-03-19' => 'Hari Suci Nyepi', '2026-03-21' => 'Idulfitri 1447 H', '2026-03-22' => 'Idulfitri 1447 H', '2026-04-03' => 'Wafat Yesus Kristus', '2026-04-05' => 'Paskah', '2026-05-01' => 'Hari Buruh', '2026-05-14' => 'Kenaikan Yesus Kristus', '2026-05-27' => 'Iduladha 1447 H', '2026-05-31' => 'Hari Raya Waisak', '2026-06-01' => 'Hari Lahir Pancasila', '2026-06-16' => 'Tahun Baru Islam 1448 H', '2026-08-17' => 'Hari Kemerdekaan RI', '2026-08-25' => 'Maulid Nabi', '2026-12-25' => 'Hari Raya Natal',
        '2027-01-01' => 'Tahun Baru 2027', '2027-01-05' => 'Isra Mikraj 1448 H', '2027-02-06' => 'Tahun Baru Imlek', '2027-03-08' => 'Hari Suci Nyepi', '2027-03-10' => 'Idulfitri 1448 H', '2027-03-11' => 'Idulfitri 1448 H', '2027-03-26' => 'Wafat Yesus Kristus', '2027-03-28' => 'Paskah', '2027-05-01' => 'Hari Buruh', '2027-05-06' => 'Kenaikan Yesus Kristus', '2027-05-17' => 'Iduladha 1448 H', '2027-05-20' => 'Hari Raya Waisak', '2027-06-01' => 'Hari Lahir Pancasila', '2027-06-06' => 'Tahun Baru Islam 1449 H', '2027-08-15' => 'Maulid Nabi', '2027-08-17' => 'Hari Kemerdekaan RI', '2027-12-25' => 'Hari Raya Natal', '2027-12-26' => 'Isra Mikraj 1449 H',
    ];

    /** awalan|tujuan|perkiraan km garis lurus dari Gunung Putri. Awalan terpanjang yang cocok dipakai. */
    public const AREAS = <<<'T'
021|Jakarta, Bogor utara, Depok, Tangerang, Bekasi|35
021879|Sentral 021-879x (satu sentral dengan kantor)|5
08|Seluler, semua operator|15
0251|Bogor|18
0252|Rangkasbitung|72
0253|Pandeglang|88
0254|Serang/Cilegon|90
0260|Subang|97
0261|Sumedang|122
0262|Garut|140
0263|Cianjur|49
0264|Purwakarta|62
0265|Tasikmalaya/Ciamis|176
0266|Sukabumi|51
0267|Karawang|49
022|Bandung|95
0231|Cirebon|187
0232|Kuningan|185
0233|Majalengka|154
0234|Indramayu|159
024|Semarang|394
0271|Surakarta|452
0272|Klaten|432
0273|Wonogiri|470
0274|Yogyakarta|412
0275|Purworejo|371
0276|Boyolali|426
0280|Majenang|227
0281|Purwokerto|281
0282|Cilacap|273
0283|Tegal|252
0284|Pemalang|279
0285|Pekalongan|312
0286|Banjarnegara/Wonosobo|337
0287|Kebumen|333
0289|Bumiayu|250
0291|Kudus/Jepara|438
0292|Purwodadi|450
0293|Magelang|385
0294|Kendal|369
0295|Pati/Rembang|460
0296|Blora|503
0298|Salatiga|411
031|Surabaya|653
0321|Mojokerto/Jombang|622
0322|Lamongan|615
0323|Sampang|707
0324|Pamekasan|731
0325|Bawean|641
0327|Kangean|941
0328|Sumenep|772
0331|Jember|775
0332|Bondowoso|781
0333|Banyuwangi|848
0334|Lumajang|722
0335|Probolinggo|713
0336|Ambulu|770
0338|Situbondo|798
0341|Malang|655
0342|Blitar|609
0343|Pasuruan|677
0351|Madiun|527
0352|Ponorogo|528
0353|Bojonegoro|556
0354|Kediri|585
0355|Tulungagung|581
0356|Tuban|572
0357|Pacitan|502
0358|Nganjuk|567
0361|Denpasar|950
0362|Singaraja|923
0363|Amlapura|986
0365|Negara|878
0366|Klungkung/Bangli|966
0368|Baturiti|937
0370|Mataram|1044
0371|Sumbawa|1184
0372|Taliwang|1127
0373|Dompu|1296
0374|Bima|1324
0376|Selong|1090
0380|Kupang|1882
0381|Ende|1649
0382|Maumere|1706
0383|Larantuka|1786
0385|Labuan Bajo/Ruteng|1515
0386|Kalabahi|1954
0387|Waingapu|1514
0388|Kefamenanu|1965
0389|Atambua|2004
0401|Kendari|1751
0402|Baubau|1741
0403|Raha|1761
0404|Wangi-wangi|1850
0405|Kolaka|1649
0410|Pangkep|1413
0411|Makassar|1395
0413|Bulukumba|1475
0414|Benteng Selayar|1500
0417|Malino|1441
0418|Takalar|1393
0419|Jeneponto|1423
0420|Enrekang|1463
0421|Parepare|1436
0422|Majene|1377
0423|Makale/Rantepao|1484
0426|Mamuju|1395
0427|Barru|1427
0428|Polewali|1420
0430|Amurang|2139
0431|Manado|2180
0432|Tahuna|2349
0433|Melonguane|2486
0434|Kotamobagu|2093
0435|Gorontalo|1956
0438|Bitung|2212
0443|Marisa|1839
0445|Buol|1822
0450|Parigi|1603
0451|Palu|1567
0452|Poso|1637
0453|Tolitoli|1755
0457|Donggala|1564
0458|Tentena|1611
0461|Luwuk|1867
0462|Banggai|1919
0463|Bunta|1800
0464|Ampana|1745
0465|Kolonedale|1676
0471|Palopo|1524
0481|Watampone|1503
0482|Sinjai|1485
0484|Watansoppeng|1458
0485|Sengkang|1477
0511|Banjarmasin|922
0512|Pelaihari|921
0513|Muara Teweh|1078
0517|Kandangan|1015
0518|Kotabaru|1095
0519|Muara Teweh/Puruk Cahu|1071
0522|Ampah|1043
0525|Buntok|1026
0526|Tanjung|1055
0527|Amuntai|1030
0528|Purukcahu|1071
0531|Sampit|801
0532|Pangkalan Bun|673
0534|Ketapang|617
0536|Palangka Raya|911
0537|Kuala Kurun|977
0538|Kuala Pembuang|713
0539|Kuala Kuayan|799
0541|Samarinda|1317
0542|Balikpapan|1244
0543|Tanah Grogot|1149
0545|Melak|1212
0548|Bontang|1387
0549|Sangatta|1414
0551|Tarakan|1612
0552|Tanjung Selor|1557
0553|Malinau|1556
0554|Tanjung Redeb|1517
0556|Nunukan|1679
0561|Pontianak|765
0562|Singkawang/Sambas|852
0563|Ngabang|833
0564|Sanggau|840
0565|Sintang|888
0567|Putussibau|1054
0568|Nanga Pinoh|868
061|Medan|1443
0620|Pangkalan Brandan|1507
0621|Tebing Tinggi|1386
0622|Pematang Siantar|1361
0623|Kisaran/Tanjung Balai|1324
0624|Rantau Prapat|1233
0625|Parapat|1345
0626|Pangururan|1358
0627|Sidikalang|1398
0628|Kabanjahe|1414
0629|Kutacane|1497
0630|Teluk Dalam|1274
0631|Sibolga|1281
0632|Balige|1308
0633|Tarutung|1289
0634|Padang Sidempuan|1215
0635|Gunung Tua|1197
0636|Panyabungan|1149
0638|Barus|1332
0639|Gunungsitoli|1343
0641|Langsa|1568
0642|Blangkejeren|1573
0643|Takengon|1663
0644|Bireuen|1721
0645|Lhokseumawe|1686
0646|Idi|1623
0650|Sinabang|1533
0651|Banda Aceh|1853
0652|Sabang|1880
0653|Sigli|1790
0654|Calang|1760
0655|Meulaboh|1678
0656|Tapaktuan|1527
0658|Singkil|1402
0659|Blangpidie|1591
0702|Tebing Tinggi Sumsel|529
0711|Palembang|453
0712|Kayu Agung|411
0713|Prabumulih|448
0714|Sekayu|521
0715|Belinyu|551
0716|Muntok|524
0717|Pangkalpinang|489
0718|Koba/Toboali|445
0719|Tanjung Pandan|422
0721|Bandar Lampung|214
0722|Kota Agung|273
0723|Blambangan Umpu|337
0724|Kotabumi|285
0725|Metro|230
0726|Menggala|285
0727|Kalianda|165
0728|Liwa|349
0729|Pringsewu|245
0730|Pagar Alam|486
0731|Lahat|475
0732|Curup|587
0733|Lubuklinggau|568
0734|Muara Enim|466
0735|Baturaja|397
0736|Bengkulu|591
0737|Arga Makmur|620
0738|Muara Aman|640
0739|Manna|494
0741|Jambi|650
0742|Kuala Tungkal|734
0743|Muara Bulian|664
0744|Muara Tebo|742
0745|Sarolangun|655
0746|Bangko|707
0747|Muara Bungo|765
0748|Sungai Penuh|782
0751|Padang|950
0752|Bukittinggi|995
0753|Lubuk Sikaping|1045
0754|Sawahlunto/Sijunjung|934
0755|Solok|935
0756|Painan|902
0757|Balai Selasa|849
0759|Tua Pejat|948
0760|Teluk Kuantan|885
0761|Pekanbaru|982
0762|Bangkinang|997
0763|Selatpanjang|952
0764|Siak|970
0765|Dumai|1087
0766|Bengkalis|1029
0767|Bagansiapiapi|1172
0768|Tembilahan|797
0769|Rengat|831
0770|Muara Lembu|912
0771|Tanjung Pinang|864
0772|Tarempa|1079
0773|Ranai|1168
0776|Dabo|712
0777|Tanjung Balai Karimun|915
0778|Batam|901
0779|Kundur|894
0901|Timika|3327
0902|Agats|3456
0910|Bandaneira|2556
0911|Ambon|2378
0913|Namlea|2266
0914|Masohi|2468
0915|Bula|2641
0916|Tual|2861
0917|Dobo|3022
0918|Saumlaki|2698
0921|Soasiu/Tidore|2416
0922|Jailolo|2433
0923|Morotai|2557
0924|Tobelo|2515
0927|Labuha|2374
0929|Sanana|2172
0931|Saparua|2431
0951|Sorong|2772
0952|Teminabuan|2842
0955|Bintuni|2992
0956|Fakfak|2843
0957|Kaimana|2993
0966|Sarmi|3569
0967|Jayapura|3773
0969|Wamena|3559
0971|Merauke|3700
0975|Tanah Merah|3692
0980|Ransiki|3075
0981|Biak|3290
0983|Serui|3293
0984|Nabire|3188
0986|Manokwari|3077
T;

    /** grup|tarif per menit|tujuan:kode,kode;... Tanda * = tidak dipakai otomatis karena kodenya menimpa tarif umum negara. */
    public const SLI = <<<'T'
1|4550|Brunei Darussalam:673;Myanmar:95;Malaysia:60;Philippines:63;Singapore:65;Thailand:66;Vietnam:84;Australia:61;Fiji:679;French Polynesia:689;Marshall Islands (Majuro):692;Micronesia:691;New Zealand:64;Palau:680;Samoa:685;New Caledonia:687
2|5850|United States / Canada:1;American Samoa:1684;Anguilla:1264;Antigua and Barbuda:1268;Bahamas:1242;Barbados:1246;Bermuda:1441;British Virgin Islands:1284;Cayman Islands:1345;Dominica:1767;Dominican Republic:1809,1829;Grenada/Carriacou:1473;Guam:1671;Hawaii:1808;Jamaica:1876;Montserrat:1664;Northern Marianas:1670;Puerto Rico:1787,1939;St Kitts Et Nevis:1869;St Lucia:1758;St Vincent & the Grenadines:1784;Trinidad & Tobago:1868;Turks & Caicos:1649;U.S. Virgin Islands:1340;Argentina:54;Belize:501;Bolivia:591;Brazil:55;Chile:56;Colombia:57;Costa Rica:506;Ecuador:593;El Salvador:503;French Antilles (Guadeloupe, etc.):590;French Guiana:594;Guatemala:502;Guyana:592;Honduras:504;Martinique:596;Mexico:52;Nicaragua:505;Panama:507;Paraguay:595;Peru:51;St Pierre Et Miquelon:508;Suriname:597;Uruguay:598;Venezuela:58;Algeria:213;Aruba:297;Benin:229;Botswana:267;Burkina Faso:226;Burundi:257;Cape Verde:238;Central African Republic:236;Chad:235;Congo (Kinshasa):243;Cote d'Ivoire:225;Djibouti:253;Egypt:20;Eritrea:291;Ethiopia:251;Faroe Islands:298;Gabon:241;Gambia:220;Ghana:233;Guinea:224;Kenya:254;Lesotho:266;Liberia:231;Libya:218;Mali:223;Mauritius:230;Mayotte Et Reunion:262;Morocco:212;Mozambique:258;Namibia:264;Nigeria:234;Rwanda:250;Senegal:221;Somalia:252;South Africa:27;Sudan:249;Swaziland:268;Tanzania:255;Togolese Republic:228;Tunisia:216;Uganda:256;Zambia:260;Zimbabwe:263;Bangladesh:880;Cambodia:855;China:86;Hong Kong:852;Japan:81;Russia / Kazakhstan:7;Laos:856;Macao:853;South Korea:82;Taiwan:886;Azerbaijan:994;Bhutan:975;Georgia:995;India:91;Kyrgyz Republic:996;Mongolia:976;Nepal:977;Pakistan:92;Palestine:970;Sri Lanka:94;Tajikistan:992;Turkey:90;Turkmenistan:993;Uzbekistan:998;Cameroon:237;Malawi:265
2|6810|Haiti:509
2|7030|Comoros:269
2|7410|South Sudan:211
2|7440|Sierra Leone:232
3|8000|Albania:355;Andorra:376;Armenia:374;Austria:43;Belarus:375;Belgium:32;Bosnia Et Hercegovina:387;Bulgaria:359;Croatia:385;Cyprus:357;Czech Republic:420;Denmark:45;Estonia:372;Finland:358;France:33;Germany:49;Gibraltar:350;Greece:30;Hungary:36;Iceland:354;Ireland:353;Italy:39;Latvia:371;Liechtenstein:423;Luxembourg:352;Macedonia:389;Malta:356;Moldova:373;Monaco:377;Montenegro:382;Netherlands:31;Norway:47;Poland:48;Portugal:351;Romania:40;San Marino:378;Serbia / Yugoslavia:381;Slovakia:421;Slovenia:386;Spain:34;Sweden:46;Switzerland:41;Ukraine:380;United Kingdom:44;Vatican City:379
3|8500|Afghanistan:93;Bahrain:973;Iran:98;Iraq:964;Israel:972;Jordan:962;Kuwait:965;Lebanon:961;Oman:968;Qatar:974;Saudi Arabia:966;Syria:963;United Arab Emirates:971;Yemen:967
3|8260|Netherlands Antilles:599
3|8320|Equatorial Guinea:240
3|8770|Congo (Brazzaville):242
3|9040|Niger:227
3|9050|Mauritania:222
4|10530|Madagascar:261
4|10870|Seychelles:248
4|12010|Angola:244
4|12410|Maldives:960
4|19640|Falkland Islands:500
4|25740|Nauru:674
4|18190|Tonga:676;Vanuatu:678
4|21000|Australian External Territories:672;Christmas Island / Cocos (Keeling):61891;Cook Islands:682;Cuba:53;East Timor:670;Greenland:299;Guinea-Bissau:245;Kiribati, Gilbert Is:686;Lithuania:370;Niue Island:683;North Korea:850;Papua New Guinea:675;Sao Tome Et Principe:239;Solomon Islands:677;St Helena Et Tristan da Cunha:290;Tuvalu, Ellice Is (Saipan):688;Wallis & Futuna:681
5|30580|Ascension:247
5|39410|Tokelau:690
5|43270|Diego-Garcia:246
6|31958|Inmarsat Satellite All:87;Russia - Mobile Global:7954;France - Mobile Globalstar:336380,3364000,3364001,3364002,3364003,3364004
6|59424|International Network Satellite:882,883
7|10949|Australia - Special Service:6133;Australia - Priority 1300:6113;Austria - Special Services:43711,43720,43730,43740,43780,43810,43820;*Austria Other:43;Belarus Mobility Services:375000000,37533344,37533357;Belarus Special Services:37506,37510,37515,37517,37521,37522,37523,37526,37560;Cameroon (khusus):2378;Finland Special Services / Corporate:35810,35820,35829,35830,35839,35860,35870,358700,35873,35875,35876,358800;France Special Service:3380,3381,3382,3383,3384,3385,3386,3387,33880,33881,33882,33883,33884,3389064,3389071,33891,33892,33893,33894,33895,33896,33897,33898,33899,3396,3397,3398;*France-Alternative-Network:331,332,333,334,335,339;*France Other:33;*Guinea Bissau (khusus):245,2453;Guinea Bissau Special Services:2454000,2454200,2454500,24549;Ireland Special Services:35376,353818;Latvia Mobility Services:3712400,3712500,3712501,3712769,3712791,3712795,3712797,3712840,3712900,37165153,37165158,37165159,37165418,37168504,37168519,3716891,3717870,3717880,3717887,37180400,3718060,371810,3719010,3719040,3719060;*Latvia Special Mobile:3712,3716,3717,3718,3719;Madagascar Special Services A / Gulfsat:261200,2612002,26122;Netherlands - Special Services:31660,31670,31671,31672,31673,31674,31675,316760,31677,31678,31679,3184,3185,3187,31900,31906,31909;Niger Special Services:2271,227201,2272039,22739,22793009;Niger-Republic-Premium:22718,22719,2272018,2272019;Niger-Republic-Space-Mob1:2272010;South Africa Special Services:27100,27120,27130,27140,27150,27160,27180,27210,27310,27320,27410,27510,27873;*South Africa OLO:270,271,272,273,274,275,276,277,278,279;Spain - Special Services:3451,34510,34511,345120,345121,345122,345123,345124,345125,345126,34512700,34512702,34512703,34512704,34512705,34512706,34512707,34512708,34512709,3451271,3451272,3451273,3451274,3451275,3451276,3451277,3451278,3451279,345128,345129,34513,34514,34515,34516,34517,34518,34519,3470,34902;Taiwan - Mobility Services:8869401,8869402,8869403,8869404,8869405,886941,8869430,8869431,8869432,8869433,8869435,8869436,8869437,8869438,8869439,8869455,8869456,8869457,8869458,8869459,8869461,8869463,8869465,8869466,8869467,8869468,8869469,8869470,8869471,8869472,8869476,8869478,8869490,8869491,8869492,8869498,8869499,886951,8869713,8869770,8869771,8869772,8869773,8869774,8869775,8869776,8869777,887000000000;Turkey - Nomadic / Alt:90850;Turkey 444 Services:90444;*Turkey Special:902,903,904;*Turkey Other:90;Germany (Harmonized Serv):49116;Germany (In-Services):4918;*Chile-Rural:561,562,563,564,565,566,567;Liechtenstein - Mobile:42360,42361,42362,42363,42364,42365,42366,42367,42368;Liechtenstein - Mob (Gold):4236,4237;Armenia - Special Services:37460;*Armenia Proper:374;*Comoros (khusus):269;Comoros Special Services:2698,269800,269900;Comoros Mobile VAS:26939,26990,26991;Kazakhstan - Special Services:7760,7762,7763,7764,7780,7788,7790;*Vanuatu Other:678;*Ukraine Proper:380;Ukraine Special Services:38090030,3810000000
T;
}
