#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <math.h>
#include <stdlib.h>
#include <ctype.h>

// ===========================================
// SMARTGROW - MANUAL DAN AUTO SESUAI JADWAL
// ===========================================

// WIFI
const char* WIFI_SSID = "YOUR_WIFI_SSID";
const char* WIFI_PASSWORD = "YOUR_WIFI_PASSWORD";

// API WEBSITE PHP
const char* INGEST_URL =
  "http://YOUR_LAN_IP:8081/api/ingest.php";

const char* DEVICE_CODE = "SG-001";
const char* POLL_URL = "http://YOUR_LAN_IP:8081/api/poll.php";
const char* API_KEY = "YOUR_DEVICE_API_KEY";

// ===========================================
// MAPPING PIN
// ===========================================

const int T1_PIN = 32;
const int T2_PIN = 35;
const int T3_PIN = 36;

const int PH_PIN = 33;
const int TDS_PIN = 34;

const int RELAY1_PIN = 19;
const int RELAY2_PIN = 18;
const int RELAY3_PIN = 5;
const int RELAY4_PIN = 17;

// Relay aktif LOW
const bool RELAY_ACTIVE_LOW = true;

// ===========================================
// KALIBRASI TANAH TERPISAH - HASIL KALIBRASI AKTUAL
// ===========================================

// Kalibrasi fisik T1, T2, dan T3 sudah dilakukan.
// Nilai RAW tanah kering dan basah diambil dari pengujian pengguna.
const bool SOIL_CALIBRATED = true;

const int T1_DRY = 1911;
const int T1_WET = 990;

const int T2_DRY = 1535;
const int T2_WET = 756;

const int T3_DRY = 1779;
const int T3_WET = 940;

// Pengaturan pembacaan moisture mengikuti sketch kalibrasi.
const int SOIL_SAMPLE_COUNT = 30;
const float SOIL_EMA_ALPHA = 0.25f;

// Variabel filter EMA untuk setiap sensor.
float filteredSoilT1 = 0.0f;
float filteredSoilT2 = 0.0f;
float filteredSoilT3 = 0.0f;
bool firstSoilReading = true;

// ===========================================
// KALIBRASI pH DAN TDS
// ===========================================

// pH: parameter hasil pengujian kalibrasi pengguna.
// TRUE mengizinkan pengiriman data; verifikasi kualitas air AUTO tetap terpisah.
const bool PH_CALIBRATED = true;
const bool TDS_CALIBRATED = false; // Ubah true hanya setelah kalibrasi larutan standar berhasil

// Parameter pH dari sketch kalibrasi GPIO33
const float PH_SLOPE = -5.70f;
const float PH_OFFSET = 18.40f + 0.50f;

// Faktor awal TDS: ganti dengan faktor hasil kalibrasi larutan standar.
// Faktor dari Serial Monitor berlaku sampai ESP32 di-reset.
const float TDS_FACTOR_DEFAULT = 1.0f;
float tdsCalibrationFactor = TDS_FACTOR_DEFAULT;
const float WATER_TEMPERATURE = 25.0f;

// ===========================================
// TIMER
// ===========================================

const unsigned long SEND_INTERVAL = 10000UL;
const unsigned long WIFI_RETRY_INTERVAL = 10000UL;
const unsigned long POLL_INTERVAL = 2000UL;
const unsigned long PUMP_MAX_MS = 60000UL;
// Poll pertama hanya untuk sinkronisasi. API sudah menghapus PUMP_ON PENDING
// yang lebih tua dari 30 detik; perintah baru dari scheduler tetap boleh diproses.
bool firstSuccessfulPoll = true;
const float AUTO_DRY_THRESHOLD = 40.0f;
// AUTO boleh digunakan hanya setelah kualitas air terkalibrasi dan sesuai.
const bool AUTO_TEST_MODE = false; // Jalur relay fisik aktif hanya jika semua pengaman lulus.
const bool ENABLE_AUTO_WATERING = true; // Fitur AUTO diizinkan, tetapi tetap dikunci oleh verifikasi kualitas air.
const bool AUTO_WATER_QUALITY_VERIFIED = false; // Tetap false sampai TDS dan kualitas air benar-benar diverifikasi.

unsigned long lastSendMs = 0;
unsigned long lastPollMs = 0;
unsigned long lastWifiAttemptMs = 0;

bool firstWifiAttempt = true;
bool wifiWasConnected = false;

// ===========================================
// DATA SENSOR
// ===========================================

int rawT1 = 0;
int rawT2 = 0;
int rawT3 = 0;
float rawPH = 0.0f; // Rata-rata enam sampel tengah, termasuk pecahan
int rawTDS = 0;
int rawTDSMin = 0;
int rawTDSMax = 0;
uint32_t tdsMilliVoltsMin = 0;
uint32_t tdsMilliVoltsMax = 0;

float moisture1 = 0;
float moisture2 = 0;
float moisture3 = 0;

float waterPH = 0;
float waterTDS = 0;
float tdsRaw = 0.0f;
unsigned long lastTdsReadMs = 0;
bool tdsHasReading = false;

float phVoltage = 0;
float tdsVoltage = 0;

bool validT1 = false;
bool validT2 = false;
bool validT3 = false;
bool validPH = false;
bool validTDS = false;

bool sensorOK = false;

String waterQuality = "BELUM_DIKETAHUI";
String deviceMode = "MANUAL";
// Status setiap pompa sepenuhnya terpisah.
bool pumpOn[3] = {false, false, false};
bool pumpTimed[3] = {false, false, false};
unsigned long pumpStartedMs[3] = {0, 0, 0};
unsigned long pumpDurationMs[3] = {0, 0, 0};
long autoCommandId[3] = {0, 0, 0};
long pendingAutoAckId[3] = {0, 0, 0};
const int PUMP_PINS[3] = {RELAY1_PIN, RELAY2_PIN, RELAY3_PIN};

// ===========================================
// FUNGSI ADC
// ===========================================

// Validasi rentang ADC ESP32 12-bit.
bool validADC(int raw) {
  return raw > 20 && raw < 4075;
}

// ===========================================
// MEMBACA 3 SENSOR MOISTURE
// AVERAGE 30 SAMPEL - SESUAI KODE KALIBRASI
//
// Catatan: fungsi menggunakan parameter referensi (int &)
// agar kompatibel dengan auto-prototype Arduino IDE.
// ===========================================

void readSoilSensorAverage(int &t1Average, int &t2Average, int &t3Average) {
  long total1 = 0;
  long total2 = 0;
  long total3 = 0;

  for (int i = 0; i < SOIL_SAMPLE_COUNT; i++) {
    total1 += analogRead(T1_PIN);
    total2 += analogRead(T2_PIN);
    total3 += analogRead(T3_PIN);
    delay(5);
  }

  t1Average = total1 / SOIL_SAMPLE_COUNT;
  t2Average = total2 / SOIL_SAMPLE_COUNT;
  t3Average = total3 / SOIL_SAMPLE_COUNT;
}

// ===========================================
// EMA FILTER MOISTURE
// ===========================================

float applySoilEMA(float current, float previous) {
  return (SOIL_EMA_ALPHA * current) +
         ((1.0f - SOIL_EMA_ALPHA) * previous);
}

// ===========================================
// KALIBRASI MOISTURE
// RAW MENJADI PERSENTASE 0-100%
// ===========================================

float calculateMoisture(
  float raw,
  int dryValue,
  int wetValue
) {
  if (dryValue == wetValue) {
    return -1.0f;
  }

  float value =
    ((float)(dryValue - raw) /
     (float)(dryValue - wetValue)) * 100.0f;

  return constrain(value, 0.0f, 100.0f);
}

// Skala ADC sementara hanya sebagai fallback jika kalibrasi dinonaktifkan.
float soilPreview(int raw) {
  return constrain(
    (1.0f - raw / 4095.0f) * 100.0f,
    0.0f,
    100.0f
  );
}

// ===========================================
// BACA DAN FILTER T1, T2, T3
// ===========================================

void readSoilSensors() {
  // Ambil rata-rata 30 sampel untuk ketiga sensor.
  int averageT1 = 0;
  int averageT2 = 0;
  int averageT3 = 0;
  readSoilSensorAverage(averageT1, averageT2, averageT3);

  // Inisialisasi EMA menggunakan pembacaan pertama.
  if (firstSoilReading) {
    filteredSoilT1 = averageT1;
    filteredSoilT2 = averageT2;
    filteredSoilT3 = averageT3;
    firstSoilReading = false;
  } else {
    filteredSoilT1 = applySoilEMA(averageT1, filteredSoilT1);
    filteredSoilT2 = applySoilEMA(averageT2, filteredSoilT2);
    filteredSoilT3 = applySoilEMA(averageT3, filteredSoilT3);
  }

  // Simpan RAW hasil filter agar format data utama tetap sama.
  rawT1 = (int)round(filteredSoilT1);
  rawT2 = (int)round(filteredSoilT2);
  rawT3 = (int)round(filteredSoilT3);

  // Validasi ADC masing-masing sensor.
  validT1 = validADC(rawT1);
  validT2 = validADC(rawT2);
  validT3 = validADC(rawT3);

  // Konversi menggunakan kalibrasi independen T1, T2, dan T3.
  if (SOIL_CALIBRATED) {
    moisture1 = calculateMoisture(
      filteredSoilT1, T1_DRY, T1_WET
    );

    moisture2 = calculateMoisture(
      filteredSoilT2, T2_DRY, T2_WET
    );

    moisture3 = calculateMoisture(
      filteredSoilT3, T3_DRY, T3_WET
    );
  } else {
    moisture1 = soilPreview(rawT1);
    moisture2 = soilPreview(rawT2);
    moisture3 = soilPreview(rawT3);
  }
}

// ===========================================
// BACA SENSOR pH
// ===========================================

void readPHSensor() {
  int buffer_arr[10];
  unsigned long avgval = 0;

  // Ambil 10 sampel dengan jeda 30 ms, sesuai sketch kalibrasi.
  for (int i = 0; i < 10; i++) {
    buffer_arr[i] = analogRead(PH_PIN);
    delay(30);
  }

  // Urutkan dari nilai ADC terkecil sampai terbesar.
  for (int i = 0; i < 9; i++) {
    for (int j = i + 1; j < 10; j++) {
      if (buffer_arr[i] > buffer_arr[j]) {
        int temp = buffer_arr[i];
        buffer_arr[i] = buffer_arr[j];
        buffer_arr[j] = temp;
      }
    }
  }

  // Buang dua sampel terkecil dan dua sampel terbesar.
  for (int i = 2; i < 8; i++) {
    avgval += buffer_arr[i];
  }

  rawPH = avgval / 6.0f;
  validPH = rawPH > 20.0f && rawPH < 4075.0f;

  // Persamaan yang sama dengan sketch hasil kalibrasi pH.
  phVoltage = (float)avgval * 3.3f / 4095.0f / 6.0f;
  waterPH = (PH_SLOPE * phVoltage) + PH_OFFSET;

  // Pertahankan batas keluaran dari firmware utama.
  waterPH = constrain(waterPH, 0.0f, 14.0f);
}

// ===========================================
// BACA SENSOR TDS
// ===========================================

void handlePumpTimer();

void readTDSSensor() {
  const int samples = 30;
  unsigned long adcSum = 0;
  unsigned long mvSum = 0;
  int rawMin = 4095;
  int rawMax = 0;
  uint32_t mvMin = 10000;
  uint32_t mvMax = 0;

  // Buang satu pembacaan setelah kanal ADC berpindah dari sensor lain.
  (void)analogRead(TDS_PIN);
  delay(20);

  for (int i = 0; i < samples; i++) {
    int raw = analogRead(TDS_PIN);
    uint32_t mv = analogReadMilliVolts(TDS_PIN);

    adcSum += (uint32_t)raw;
    mvSum += mv;

    if (raw < rawMin) rawMin = raw;
    if (raw > rawMax) rawMax = raw;
    if (mv < mvMin) mvMin = mv;
    if (mv > mvMax) mvMax = mv;

    delay(20);
    handlePumpTimer();
  }

  rawTDS = (int)(adcSum / samples);
  rawTDSMin = rawMin;
  rawTDSMax = rawMax;
  tdsMilliVoltsMin = mvMin;
  tdsMilliVoltsMax = mvMax;
  tdsVoltage = (mvSum / (float)samples) / 1000.0f;

  // Hitung PPM estimasi dari tegangan AO. Faktor 1.0 belum menggantikan
  // kalibrasi menggunakan larutan standar TDS yang diketahui nilainya.
  float compensation = 1.0f + 0.02f * (WATER_TEMPERATURE - 25.0f);
  float v = tdsVoltage / compensation;
  tdsRaw = (133.42f * powf(v, 3) - 255.86f * powf(v, 2)
            + 857.39f * v) * 0.5f;
  waterTDS = tdsRaw * tdsCalibrationFactor;

  if (!isfinite(waterTDS) || waterTDS < 0.0f) {
    waterTDS = 0.0f;
  }

  // VALIDASI TDS BERDASARKAN TEGANGAN mV.
  // Tes fisik terbaru pada ADC_0db menunjukkan RAW 27-41 dan sekitar
  // 170 mV. RAW tetap dicatat sebagai diagnostik; validitas PPM estimasi
  // memakai tegangan mV yang terukur dan hasil perhitungan finite.
  bool voltageValid = isfinite(tdsVoltage)
                   && tdsVoltage >= 0.08f
                   && tdsVoltage < 1.25f;
  bool ppmValid = isfinite(tdsRaw)
               && isfinite(waterTDS)
               && waterTDS >= 0.0f;
  validTDS = voltageValid && ppmValid;

  lastTdsReadMs = millis();
  tdsHasReading = true;
}

// Input larutan standar melalui Serial Monitor, tanpa readStringUntil yang blocking.
// Gunakan Newline atau Both NL & CR, lalu kirim angka ppm (misal 707).
void handleTdsCalibrationSerial() {
  static char input[32];
  static size_t len = 0;
  static bool overflow = false;
  for (int i = 0; i < 64 && Serial.available() > 0; i++) {
    char c = (char)Serial.read();
    if (c == '\r' || c == '\n') {
      if (len == 0 && !overflow) continue;
      input[len] = '\0';
      char* end = nullptr;
      float reference = strtof(input, &end);
      bool parsed = end != input;
      while (*end && isspace((unsigned char)*end)) end++;
      bool accepted = !overflow && parsed && *end == '\0' &&
        isfinite(reference) && reference > 0.0f && tdsHasReading &&
        millis() - lastTdsReadMs <= 30000UL && validTDS && tdsRaw > 0.0f;
      float factor = accepted ? reference / tdsRaw : 0.0f;
      if (accepted && isfinite(factor) && factor > 0.0f) {
        tdsCalibrationFactor = factor;
        waterTDS = tdsRaw * tdsCalibrationFactor;
        Serial.println("=== KALIBRASI TDS BERHASIL ===");
        Serial.printf("TDS Referensi: %.2f ppm\n", reference);
        Serial.printf("Faktor Kalibrasi Baru: %.4f\n", tdsCalibrationFactor);
        Serial.printf("TDS Kalibrasi: %.2f ppm\n", waterTDS);
        Serial.println("Salin faktor ke TDS_FACTOR_DEFAULT agar tetap setelah reset.");
      } else {
        Serial.println("[TDS] Input tidak valid atau pembacaan belum siap. Tunggu data sensor terbaru.");
      }
      len = 0;
      overflow = false;
    } else if (len < sizeof(input) - 1 && !overflow) {
      input[len++] = c;
    } else {
      overflow = true;
    }
  }
}

// ===========================================
// KUALITAS SENSOR
// ===========================================

void readAllSensors() {
  readSoilSensors();
  readPHSensor();
  readTDSSensor();

  // Validasi seluruh sensor
  sensorOK =
    SOIL_CALIBRATED &&
    validT1 &&
    validT2 &&
    validT3 &&
    validPH &&
    validTDS &&
    PH_CALIBRATED &&
    TDS_CALIBRATED &&
    AUTO_WATER_QUALITY_VERIFIED;

  // Pemeriksaan kualitas air
  waterQuality = "BELUM_DIKETAHUI";

  if (AUTO_WATER_QUALITY_VERIFIED &&
      validPH && validTDS &&
      PH_CALIBRATED && TDS_CALIBRATED) {

    waterQuality =
      (waterPH >= 5.5f && waterPH <= 7.0f)
      ? "COCOK"
      : "TIDAK_COCOK";
  }
}

// ===========================================
// RELAY - SEMUA OFF
// ===========================================

int relayOffLevel() {
  return RELAY_ACTIVE_LOW ? HIGH : LOW;
}

void initializeRelays() {
  int offLevel = relayOffLevel();

  digitalWrite(RELAY1_PIN, offLevel);
  digitalWrite(RELAY2_PIN, offLevel);
  digitalWrite(RELAY3_PIN, offLevel);
  digitalWrite(RELAY4_PIN, offLevel);

  pinMode(RELAY1_PIN, OUTPUT);
  pinMode(RELAY2_PIN, OUTPUT);
  pinMode(RELAY3_PIN, OUTPUT);
  pinMode(RELAY4_PIN, OUTPUT);

  for (int i = 0; i < 3; i++) {
    pumpOn[i] = false;
    pumpTimed[i] = false;
    pumpStartedMs[i] = 0;
    pumpDurationMs[i] = 0;
  }
  Serial.println("[RELAY] STARTUP: semua relay OFF, tunggu perintah website");
}

void printRelayStatus() {
  Serial.println();
  Serial.println("========== STATUS RELAY ==========");

  const int pins[4] = {
    RELAY1_PIN,
    RELAY2_PIN,
    RELAY3_PIN,
    RELAY4_PIN
  };

  for (int i = 0; i < 4; i++) {
    int level = digitalRead(pins[i]);

    bool isOn =
      level != relayOffLevel();

    Serial.printf(
      "Relay %d GPIO%d : %s | %s\n",
      i + 1,
      pins[i],
      isOn ? "ON" : "OFF",
      level == HIGH ? "HIGH" : "LOW"
    );
  }

  Serial.printf("Mode: %s | P1:%s P2:%s P3:%s\n", deviceMode.c_str(),
                pumpOn[0] ? "ON" : "OFF", pumpOn[1] ? "ON" : "OFF", pumpOn[2] ? "ON" : "OFF");
  Serial.println("==================================");
}

// ===========================================
// MONITOR SENSOR
// ===========================================

void printSensorStatus() {
  Serial.println();
  Serial.println("========================================");
  Serial.println("   SMARTGROW - MONITOR 5 SENSOR");
  Serial.println(SOIL_CALIBRATED ? "Tanah: terkalibrasi (Dry/Wet + EMA)" : "Tanah: skala ADC sementara, AUTO ditahan");
  Serial.println("========================================");

  Serial.printf(
    "T1 GPIO32 | RAW:%d | %.2f%% | %s\n",
    rawT1,
    moisture1,
    validT1 ? "ADC OK" : "ADC BATAS - CEK SENSOR"
  );

  Serial.printf(
    "T2 GPIO35 | RAW:%d | %.2f%% | %s\n",
    rawT2,
    moisture2,
    validT2 ? "ADC OK" : "ADC BATAS - CEK SENSOR"
  );

  Serial.printf(
    "T3 GPIO36 | RAW:%d | %.2f%% | %s\n",
    rawT3,
    moisture3,
    validT3 ? "ADC OK" : "ADC BATAS - CEK SENSOR"
  );

  Serial.println();
  Serial.println("========== SENSOR pH ==========");

  Serial.printf(
    "GPIO       : %d\n",
    PH_PIN
  );

  Serial.printf(
    "RAW        : %.2f\n",
    rawPH
  );

  Serial.printf(
    "Tegangan   : %.3f V\n",
    phVoltage
  );

  Serial.printf(
    "pH         : %.2f\n",
    waterPH
  );

  Serial.printf(
    "ADC        : %s\n",
    validPH ? "OK" : "ERROR"
  );

  Serial.printf(
    "Izin data uji : %s\n",
    PH_CALIBRATED ? "TRUE" : "FALSE"
  );

  Serial.println();
  Serial.println("========== SENSOR TDS ==========");

  Serial.printf(
    "GPIO       : %d\n",
    TDS_PIN
  );
  Serial.println("ADC Atten  : ADC_0db");

  Serial.printf(
    "RAW average: %d\n",
    rawTDS
  );
  Serial.printf("RAW min/max: %d / %d\n", rawTDSMin, rawTDSMax);

  Serial.printf(
    "Tegangan   : %.3f V\n",
    tdsVoltage
  );
  Serial.printf("mV min/max : %lu / %lu mV\n",
                (unsigned long)tdsMilliVoltsMin,
                (unsigned long)tdsMilliVoltsMax);

  Serial.printf(
    "TDS        : %.2f ppm (%s)\n",
    waterTDS,
    TDS_CALIBRATED ? "TERKALIBRASI" : "ESTIMASI - BELUM KALIBRASI"
  );
  Serial.printf("TDS Awal   : %.2f ppm\n", tdsRaw);
  Serial.printf("Faktor TDS : %.4f\n", tdsCalibrationFactor);

  Serial.printf(
    "Sinyal mV  : %s\n",
    validTDS ? "VALID (untuk PPM estimasi)" : "TIDAK VALID"
  );
  Serial.printf(
    "RAW ADC    : %s\n",
    validADC(rawTDS) ? "OK" : "0 / DIAGNOSTIK"
  );
  Serial.printf(
    "Kalibrasi  : %s\n",
    TDS_CALIBRATED ? "TERKALIBRASI" : "BELUM - PPM MASIH ESTIMASI"
  );

  Serial.println();
  Serial.print("Sensor OK: ");
  Serial.println(sensorOK ? "true" : "false");
  Serial.print("Kualitas : ");
  Serial.println(waterQuality);

  printRelayStatus();
}

// ===========================================
// WIFI
// ===========================================

void maintainWiFi() {
  if (WiFi.status() == WL_CONNECTED) {
    if (!wifiWasConnected) {
      Serial.println("[WiFi] TERHUBUNG");
      Serial.print("[WiFi] IP ESP32: ");
      Serial.println(WiFi.localIP());
    }

    wifiWasConnected = true;
    return;
  }

  if (wifiWasConnected) {
    Serial.println("[WiFi] TERPUTUS");
    wifiWasConnected = false;
    firstSuccessfulPoll = true; // Setelah reconnect, PUMP_ON pertama ditolak.
  }

  unsigned long now = millis();

  if (firstWifiAttempt ||
      now - lastWifiAttemptMs >=
      WIFI_RETRY_INTERVAL) {

    firstWifiAttempt = false;
    lastWifiAttemptMs = now;

    WiFi.mode(WIFI_STA);
    WiFi.begin(
      WIFI_SSID,
      WIFI_PASSWORD
    );

    Serial.println("[WiFi] Menghubungkan...");
  }
}

// ===========================================
// KIRIM KE MYSQL
// ===========================================

void sendSensorData() {
  readAllSensors();

  // Cetak kondisi sensor dan relay
  // SEBELUM data dikirim.
  printSensorStatus();

  JsonDocument doc;

  // Monitoring sementara: kirim skala ADC tanah meski mendekati batas.
  // Validasi ADC tetap ketat untuk safety; sensor_ok tetap false.
  if (!SOIL_CALIBRATED || validT1)
    doc["moisture_1"] = moisture1;
  else
    doc["moisture_1"] = nullptr;

  if (!SOIL_CALIBRATED || validT2)
    doc["moisture_2"] = moisture2;
  else
    doc["moisture_2"] = nullptr;

  if (!SOIL_CALIBRATED || validT3)
    doc["moisture_3"] = moisture3;
  else
    doc["moisture_3"] = nullptr;

  // pH dan TDS dikirim sebagai angka
  // ketika ADC valid.
  // Nilai pH/TDS belum dikirim sebagai data valid sebelum kalibrasi.
  if (validPH && PH_CALIBRATED)
    doc["water_ph"] = waterPH;
  else
    doc["water_ph"] = nullptr;

  // Kirim angka PPM estimasi bila ADC valid agar dashboard dan MySQL
  // dapat menampilkan data. Ini TIDAK menyatakan TDS sudah terkalibrasi.
  // TDS_CALIBRATED tetap false sehingga kualitas air/AUTO tetap terkunci.
  if (validTDS && isfinite(waterTDS))
    doc["water_tds"] = waterTDS;
  else
    doc["water_tds"] = nullptr;

  doc["water_quality"] = waterQuality;
  doc["sensor_ok"] = sensorOK;

  // Status aktual yang dikendalikan firmware, bukan state dari database.
  doc["pump1_on"] = pumpOn[0];
  doc["pump2_on"] = pumpOn[1];
  doc["pump3_on"] = pumpOn[2];

  String payload;
  serializeJson(doc, payload);

  Serial.println();
  Serial.println("========== JSON KE WEBSITE ==========");
  Serial.println(payload);
  Serial.println("=====================================");

  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("[INGEST] WiFi belum terhubung");
    return;
  }

  WiFiClient client;
  HTTPClient http;

  if (!http.begin(client, INGEST_URL)) {
    Serial.println("[INGEST] HTTP begin gagal");
    return;
  }

  http.setTimeout(4000);

  http.addHeader(
    "Content-Type",
    "application/json"
  );

  http.addHeader(
    "X-Device-Code",
    DEVICE_CODE
  );

  http.addHeader(
    "X-API-Key",
    API_KEY
  );

  Serial.println("[INGEST] Mengirim 5 sensor...");

  int httpCode = http.POST(payload);

  Serial.print("[INGEST] HTTP: ");
  Serial.println(httpCode);

  if (httpCode > 0) {
    String response = http.getString();

    Serial.print("[INGEST] Response: ");
    Serial.println(response);

    if (httpCode == 200) {
      Serial.println("[INGEST] BERHASIL");
    } else {
      Serial.println("[INGEST] GAGAL DI SERVER");
    }
  } else {
    Serial.print("[INGEST] ERROR: ");
    Serial.println(http.errorToString(httpCode));
  }

  http.end();
}

// ===========================================
// KONTROL POMPA WEBSITE - POLL.PHP
// ===========================================
void stopPumpLocal(int pumpNo) {
  if (pumpNo < 1 || pumpNo > 3) return;
  int i = pumpNo - 1;
  digitalWrite(PUMP_PINS[i], relayOffLevel());
  pumpOn[i] = false;
  pumpTimed[i] = false;
  pumpStartedMs[i] = 0;
  pumpDurationMs[i] = 0;
  Serial.printf("[POMPA %d] OFF (pompa lain tidak berubah)\n", pumpNo);
}

void startPumpLocal(int pumpNo, bool isAuto, unsigned long durationMs) {
  if (pumpNo < 1 || pumpNo > 3) return;
  int i = pumpNo - 1;
  // Tidak menyentuh relay lain.
  digitalWrite(PUMP_PINS[i], RELAY_ACTIVE_LOW ? LOW : HIGH);
  pumpOn[i] = true;
  pumpTimed[i] = isAuto;
  pumpStartedMs[i] = millis();
  pumpDurationMs[i] = durationMs;
  Serial.printf("[POMPA %d] ON, %s\n", pumpNo,
                isAuto ? "AUTO dengan timer" : "MANUAL dari website");
}

void allPumpsOff() {
  for (int i = 1; i <= 3; i++) stopPumpLocal(i);
  digitalWrite(RELAY4_PIN, relayOffLevel());
  Serial.println("[POMPA] Semua OFF");
  printRelayStatus();
}

bool ackCommand(long id, const char* status) {
  if (id <= 0 || WiFi.status() != WL_CONNECTED) return false;
  WiFiClient client;
  HTTPClient http;
  if (!http.begin(client, POLL_URL)) return false;
  http.setTimeout(3000);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("X-Device-Code", DEVICE_CODE);
  http.addHeader("X-API-Key", API_KEY);
  JsonDocument doc;
  doc["command_id"] = id;
  doc["status"] = status;
  String json;
  serializeJson(doc, json);
  int code = http.POST(json);
  Serial.printf("[ACK] #%ld %s HTTP=%d\n", id, status, code);
  if (code > 0 && code != 200) Serial.println(http.getString());
  http.end();
  return code >= 200 && code < 300;
}

void handlePumpTimer() {
  for (int i = 0; i < 3; i++) {
    if (!pumpOn[i]) continue;
    unsigned long elapsed = millis() - pumpStartedMs[i];
    unsigned long allowed = pumpTimed[i] ? pumpDurationMs[i] : PUMP_MAX_MS;
    if (allowed > PUMP_MAX_MS) allowed = PUMP_MAX_MS;
    if (elapsed < allowed) continue;
    bool wasAuto = pumpTimed[i];
    long finishedId = autoCommandId[i];
    stopPumpLocal(i + 1);
    Serial.printf("[SAFETY] Pompa %d OFF setelah %lu ms\n", i + 1, elapsed);
    if (wasAuto && finishedId > 0) {
      pendingAutoAckId[i] = finishedId;
      autoCommandId[i] = 0;
    } else {
      Serial.printf("[SYNC] Pompa %d OFF; status dikirim lewat ingest berikutnya.\n", i + 1);
      lastSendMs = millis() - SEND_INTERVAL;
    }
  }
}

void processWebsiteCommand(long id, String command, String source, int pumpNo, int durationSec) {
  Serial.printf("[COMMAND] #%ld %s source=%s pump_no=%d durasi=%d mode=%s\n",
                id, command.c_str(), source.c_str(), pumpNo, durationSec, deviceMode.c_str());

  if (command == "MODE_AUTO" || command == "MODE_MANUAL") {
    allPumpsOff(); // Matikan relay sebelum operasi HTTP.
    for (int i = 0; i < 3; i++) {
      if (autoCommandId[i] > 0) {
        ackCommand(autoCommandId[i], "EXPIRED");
        autoCommandId[i] = 0;
      }
    }
    lastSendMs = millis() - SEND_INTERVAL;
    deviceMode = command == "MODE_AUTO" ? "AUTO" : "MANUAL";
    ackCommand(id, "DONE");
    return;
  }

  if (pumpNo < 1 || pumpNo > 3) {
    ackCommand(id, "EXPIRED");
    return;
  }
  int i = pumpNo - 1;

  if (command == "PUMP_OFF") {
    stopPumpLocal(pumpNo); // OFF dahulu, baru ACK.
    if (autoCommandId[i] > 0) {
      ackCommand(autoCommandId[i], "EXPIRED");
      autoCommandId[i] = 0;
    }
    lastSendMs = millis() - SEND_INTERVAL;
    printRelayStatus();
    ackCommand(id, "DONE");
    return;
  }

  if (command != "PUMP_ON") {
    ackCommand(id, "EXPIRED");
    return;
  }

  if (source == "WEB" && deviceMode == "MANUAL") {
    // Hanya target yang berubah, pompa 1/2/3 boleh ON bersama.
    if (pumpOn[i]) {
      ackCommand(id, "DONE");
      return; // Jangan memperpanjang timer pompa yang sudah ON.
    }
    startPumpLocal(pumpNo, false, PUMP_MAX_MS);
    printRelayStatus();
    ackCommand(id, "DONE");
    return;
  }

  if (source == "AUTO" && deviceMode == "AUTO") {
    // Uji komunikasi tanpa mengklaim penyiraman fisik berhasil.
    if (AUTO_TEST_MODE) {
      stopPumpLocal(pumpNo);
      lastSendMs = millis() - SEND_INTERVAL;
      Serial.printf("[AUTO TEST] Perintah #%ld diterima, pompa %d, durasi %d detik; relay tetap OFF.\n",
                    id, pumpNo, durationSec);
      ackCommand(id, "EXPIRED");
      return;
    }

    // Periksa setiap pengaman secara terpisah agar alasan penolakan terlihat.
    if (!ENABLE_AUTO_WATERING) {
      Serial.println("[AUTO BLOCK] ENABLE_AUTO_WATERING masih false.");
      ackCommand(id, "EXPIRED");
      return;
    }
    if (!SOIL_CALIBRATED) {
      Serial.println("[AUTO BLOCK] Kalibrasi moisture T1-T3 belum diaktifkan.");
      ackCommand(id, "EXPIRED");
      return;
    }
    if (!PH_CALIBRATED) {
      Serial.println("[AUTO BLOCK] Sensor pH belum dikalibrasi.");
      ackCommand(id, "EXPIRED");
      return;
    }
    if (!TDS_CALIBRATED) {
      Serial.println("[AUTO BLOCK] TDS belum dikalibrasi dengan larutan standar; pompa tetap OFF.");
      ackCommand(id, "EXPIRED");
      return;
    }
    if (!AUTO_WATER_QUALITY_VERIFIED) {
      Serial.println("[AUTO BLOCK] Kualitas air belum diverifikasi; pompa tetap OFF.");
      ackCommand(id, "EXPIRED");
      return;
    }
    if (durationSec <= 0) {
      Serial.println("[AUTO BLOCK] Durasi perintah tidak valid.");
      ackCommand(id, "EXPIRED");
      return;
    }
    if (pumpOn[i] || pendingAutoAckId[i] > 0) {
      Serial.println("[AUTO] Ditolak: target sedang aktif/ACK tertunda.");
      ackCommand(id, "EXPIRED");
      return;
    }
    readAllSensors();
    if (!validT1 || !validT2 || !validT3) {
      Serial.printf("[AUTO BLOCK] Moisture tidak valid: T1=%d T2=%d T3=%d.\n",
                    rawT1, rawT2, rawT3);
      ackCommand(id, "EXPIRED");
      return;
    }
    if (!validPH || !validTDS) {
      Serial.printf("[AUTO BLOCK] pH/TDS tidak valid: PH=%s, TDS=%s (RAW TDS=%d, %.3f V).\n",
                    validPH ? "OK" : "ERROR",
                    validTDS ? "OK" : "ERROR",
                    rawTDS, tdsVoltage);
      ackCommand(id, "EXPIRED");
      return;
    }
    float moisture = (i == 0 ? moisture1 : i == 1 ? moisture2 : moisture3);
    if (!sensorOK || moisture >= AUTO_DRY_THRESHOLD || waterQuality != "COCOK") {
      Serial.printf("[AUTO BLOCK] Sensor/air belum aman. sensorOK=%s, moisture=%.2f%%, waterQuality=%s, pH=%.2f, TDS=%.2f ppm.\n",
                    sensorOK ? "true" : "false",
                    moisture,
                    waterQuality.c_str(),
                    waterPH,
                    waterTDS);
      ackCommand(id, "EXPIRED");
      return;
    }
    autoCommandId[i] = id;
    startPumpLocal(pumpNo, true, (unsigned long)constrain(durationSec, 1, 60) * 1000UL);
    printRelayStatus();
    // poll.php: DONE untuk AUTO sesudah pompa OFF.
    return;
  }
  ackCommand(id, "EXPIRED");
}

void pollWebsite() {
  if (WiFi.status() != WL_CONNECTED) return;
  WiFiClient client;
  HTTPClient http;
  if (!http.begin(client, POLL_URL)) return;
  http.setTimeout(3000);
  http.addHeader("X-Device-Code", DEVICE_CODE);
  http.addHeader("X-API-Key", API_KEY);
  int code = http.GET();
  if (code != 200) {
    Serial.printf("[POLL] HTTP=%d\n", code);
    http.end(); return;
  }
  String response = http.getString();
  http.end();
  JsonDocument doc;
  if (deserializeJson(doc, response)) {
    Serial.println("[POLL] JSON tidak valid"); return;
  }
  String mode = doc["device"]["mode"] | "";
  if (mode == "AUTO" || mode == "MANUAL") {
    // Jika mode di DB berubah tanpa command MODE, hentikan pompa demi keamanan.
    if (mode != deviceMode) {
      // Mode berbeda: hentikan semua relay lebih dulu.
      allPumpsOff();
      for (int i = 0; i < 3; i++) {
        if (autoCommandId[i] > 0) {
          ackCommand(autoCommandId[i], "EXPIRED");
          autoCommandId[i] = 0;
        }
      }
      lastSendMs = millis() - SEND_INTERVAL;
      deviceMode = mode;
    }
  }
  JsonVariant cmd = doc["command"];
  if (cmd.isNull()) {
    if (firstSuccessfulPoll) {
      firstSuccessfulPoll = false;
      Serial.println("[STARTUP] Sinkronisasi website selesai; semua pompa tetap OFF.");
    }
    return;
  }
  long id = cmd["id"] | 0L;
  String command = cmd["command"] | "";
  String source = cmd["source"] | "";
  int pumpNo = cmd["pump_no"].isNull() ? 0 : cmd["pump_no"].as<int>();
  int durationSec = cmd["duration_sec"].isNull() ? 0 : cmd["duration_sec"].as<int>();

  // Poll pertama menyinkronkan mode dan menerima perintah baru yang masih segar.
  // api/poll.php sudah meng-expire PUMP_ON PENDING yang berumur >30 detik.
  // Jangan menolak PUMP_ON AUTO yang baru dibuat scheduler pada GET yang sama.
  if (firstSuccessfulPoll) {
    firstSuccessfulPoll = false;
    Serial.println("[STARTUP] Sinkronisasi polling selesai. Perintah baru diproses melalui pengaman AUTO.");
  }

  if (id > 0 && command.length() > 0)
    processWebsiteCommand(id, command, source, pumpNo, durationSec);
}

// ===========================================
// SETUP
// ===========================================

void setup() {
  // PENTING: relay OFF sesegera mungkin, sebelum delay, ADC dan WiFi.
  // Saat ESP32 masih bootloader, software belum dapat mengontrol pin.
  initializeRelays();
  Serial.begin(115200);
  delay(300);

  Serial.println();
  Serial.println("SMARTGROW - MANUAL DAN AUTO SESUAI JADWAL");
  Serial.println("[TDS] Untuk kalibrasi, kirim ppm larutan standar melalui Serial Monitor (Newline).");
  Serial.printf("[TDS] Faktor awal: %.4f\n", tdsCalibrationFactor);
  Serial.println("[TDS] Nilai PPM akan dikirim sebagai ESTIMASI jika ADC valid.");
  Serial.println("[TDS] AUTO tetap ditahan sampai kalibrasi dan verifikasi kualitas air selesai.");

  analogReadResolution(12);

  analogSetPinAttenuation(T1_PIN, ADC_11db);
  analogSetPinAttenuation(T2_PIN, ADC_11db);
  analogSetPinAttenuation(T3_PIN, ADC_11db);
  analogSetPinAttenuation(PH_PIN, ADC_11db);
  // Hasil tes fisik sensor menunjukkan ADC_0db yang menghasilkan
  // RAW tidak nol (27-41) dan tegangan sekitar 170 mV.
  // Karena itu gunakan ADC_0db untuk TDS pada GPIO34.
  // Pantau tegangan AO; jika mendekati batas atas rentang ADC_0db,
  // hentikan pengujian dan sesuaikan attenuation/rangkaian dengan aman.
  analogSetPinAttenuation(TDS_PIN, ADC_0db);

  pinMode(T1_PIN, INPUT);
  pinMode(T2_PIN, INPUT);
  pinMode(T3_PIN, INPUT);
  pinMode(PH_PIN, INPUT);
  pinMode(TDS_PIN, INPUT);

  allPumpsOff(); // pengamanan ulang sebelum menghubungkan WiFi

  WiFi.mode(WIFI_STA);
  maintainWiFi();

  lastSendMs = millis() - SEND_INTERVAL;
  lastPollMs = millis() - POLL_INTERVAL;
}

// ===========================================
// LOOP
// ===========================================

void loop() {
  // Selalu jalankan safety, termasuk saat WiFi putus.
  handlePumpTimer();
  handleTdsCalibrationSerial();
  maintainWiFi();
  if (WiFi.status() == WL_CONNECTED) {
    for (int i = 0; i < 3; i++) {
      if (pendingAutoAckId[i] > 0 && ackCommand(pendingAutoAckId[i], "DONE")) {
        pendingAutoAckId[i] = 0;
      }
    }
  }
  unsigned long now = millis();
  // Prioritaskan PUMP_OFF dari website di atas pengiriman sensor.
  if (now - lastPollMs >= POLL_INTERVAL) {
    lastPollMs = now;
    pollWebsite();
  }
  if (now - lastSendMs >= SEND_INTERVAL) {
    lastSendMs = now;
    sendSensorData();
  }
  handlePumpTimer();
  delay(20);
}
