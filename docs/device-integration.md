# Device integration

Devices report readings by calling one unauthenticated endpoint.

## Setup in the UI

1. Create a **sensor** for each kind of measurement (name, unit, unit symbol) and keep it active.
2. Create a **device**. Its **Code** is the secret that authorizes pushes: use a long random value.
3. Open the device and attach the sensors it reports. The edit page then shows the push URL of every sensor.

## The push endpoint

```
GET /point/push/{code}/{deviceId}/{sensorId}?value={value}
```

| Part | Meaning |
|---|---|
| `code` | The device's code |
| `deviceId` | The device id |
| `sensorId` | The sensor id |
| `value` | The reading, a number (query string) |

Example:

```sh
curl "https://pixel.example.com/point/push/9f3c1a7e/12/3?value=21.5"
```

A successful call stores a point (timestamped when the request is received) and returns `200` with an empty
body. Every failure returns `401`, whatever the reason, so a caller can't tell which part was wrong:

- `value` is missing
- the sensor doesn't exist, doesn't match `sensorId` or is inactive
- the device doesn't exist, is inactive, or `code` / `deviceId` don't match
- the sensor is not attached to the device

## Shelly script example

Shelly Gen2+ devices can run scripts. This one reports a value every minute; replace `readValue()` with the
component you want to read.

```js
let BASE_URL = "https://pixel.example.com/point/push";
let CODE = "9f3c1a7e";
let DEVICE_ID = 12;
let SENSOR_ID = 3;

function readValue() {
  // Example: the first switch's active power. Use your own component here.
  let status = Shelly.getComponentStatus("switch", 0);
  return status.apower;
}

Timer.set(60 * 1000, true, function () {
  let url = BASE_URL + "/" + CODE + "/" + DEVICE_ID + "/" + SENSOR_ID + "?value=" + readValue();

  Shelly.call("HTTP.GET", { url: url, timeout: 10 }, function (res, errCode, errMsg) {
    if (errCode !== 0 || res.code !== 200) {
      print("push failed", errCode, errMsg, res ? res.code : "");
    }
  });
});
```

## Things to know

- The code travels in the URL, so it ends up in web server access logs. Always use HTTPS, and treat the code as
  a password.
- Readings are stored with the server time, not a device timestamp. Pushes that fail are not retried.
- If [access restriction](configuration.md#access-restriction) is on, the devices' public IP address (or its
  country) must be allowed too, otherwise they get a `404`.
