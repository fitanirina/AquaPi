import http from 'k6/http';
import { check, sleep } from 'k6';
import { hmac, sha256 } from 'k6/crypto';

const baseUrl = __ENV.AQUAPI_URL;
const sensorId = __ENV.SENSOR_ID;
const sensorSecret = __ENV.SENSOR_SECRET;
if (!baseUrl || !sensorId || !sensorSecret) {
    throw new Error('Set AQUAPI_URL, SENSOR_ID and SENSOR_SECRET for a dedicated test sensor.');
}

export const options = {
    stages: [{ duration: '30s', target: 1 }, { duration: '60s', target: 3 }, { duration: '15s', target: 0 }],
    thresholds: { checks: ['rate>0.99'], http_req_duration: ['p(95)<1500'] },
};

export default function () {
    const timestamp = Math.floor(Date.now() / 1000).toString();
    const nonce = `${__VU}-${__ITER}-${Date.now()}`;
    const body = JSON.stringify({ date_mesure: new Date().toISOString(), ph: 7.1 });
    const canonical = [sensorId, timestamp, nonce, sha256(body, 'hex')].join('\n');
    const signature = hmac('sha256', sensorSecret, canonical, 'hex');
    const response = http.post(`${baseUrl}/api/v1/iot/capteurs/${sensorId}/mesures`, body, {
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Sensor-Timestamp': timestamp,
            'X-Sensor-Nonce': nonce,
            'X-Sensor-Signature': signature,
        },
        tags: { name: 'sensor_measurement_ingestion' },
    });
    check(response, { 'accepted or explicitly throttled': (res) => res.status === 201 || res.status === 429 });
    sleep(2);
}
