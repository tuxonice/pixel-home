# Device integration

Devices report readings by calling one unauthenticated endpoint.

## Setup in the UI

1. Create a **sensor** for each kind of measurement (name, unit, unit symbol) and keep it active.
2. Create a **device**. Its **Code** is the secret that authorizes pushes: use a long random value.
3. Open the device and attach the sensors it reports. The edit page then shows the push URL of every sensor.

## Several readings of the same type

A sensor is a type of measurement, and one device can have it more than once: an INA219, for example, reports a
bus voltage and a shunt voltage. Attach the type again on the device's edit page and give each one a name. The
first is channel `1`, the next `2`, and the edit page shows the push URL of each:

```sh
curl -H "X-Device-Code: 9f3c1a7e" "https://pixel.example.com/point/push/12/3?channel=2&value=1.25"
```

Values are stored with two decimals, so report small readings in a smaller unit (shunt voltage in mV, with its
own sensor type).

Removing a channel keeps its readings, and the next sensor of that type added to the device reuses the number
and shows them again.

## The push endpoint

```
GET /point/push/{deviceId}/{sensorId}?value={value}
X-Device-Code: {code}
```

| Part | Meaning |
|---|---|
| `X-Device-Code` | The device's code (request header) |
| `deviceId` | The device id |
| `sensorId` | The sensor id |
| `value` | The reading, a number (query string) |
| `channel` | Optional (query string), default `1`. Needed when a device has the same sensor type more than once |

Example:

```sh
curl -H "X-Device-Code: 9f3c1a7e" "https://pixel.example.com/point/push/12/3?value=21.5"
```

A successful call stores a point (timestamped when the request is received) and returns `200` with an empty
body. A rejected push returns `401`, whatever the reason, so a caller can't tell which part was wrong:

- the code or `value` is missing
- the sensor doesn't exist, doesn't match `sensorId` or is inactive
- the device doesn't exist, is inactive, or `code` / `deviceId` don't match
- the sensor is not attached to the device

After 10 wrong codes within a minute from one IP address for one device, that address gets `429` for that device.

## Shelly script example

Shelly Gen2+ devices can run scripts. This one reports a value every minute; replace `readValue()` with the
component you want to read. It uses `HTTP.Request` because `HTTP.GET` can't send custom headers.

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
  let url = BASE_URL + "/" + DEVICE_ID + "/" + SENSOR_ID + "?value=" + readValue();

  let request = {
    method: "GET",
    url: url,
    headers: { "X-Device-Code": CODE },
    timeout: 10
  };

  Shelly.call("HTTP.Request", request, function (res, errCode, errMsg) {
    if (errCode !== 0 || res.code !== 200) {
      print("push failed", errCode, errMsg, res ? res.code : "");
    }
  });
});
```

## Things to know

- Treat the code as a password and always use HTTPS: over plain HTTP the header can be read in transit.
- Readings are stored with the server time, not a device timestamp. Pushes that fail are not retried.
- If [access restriction](configuration.md#access-restriction) is on, the devices' public IP address (or its
  country) must be allowed too, otherwise they get a `404`.

## Migrating from the code-in-URL form

The older form, `GET /point/push/{code}/{deviceId}/{sensorId}?value={value}`, still works so that existing
devices keep reporting, but it is deprecated: the code ends up in web server access logs. If both a header and a
URL code are sent, the header wins. Each use of the old form writes a `Device pushed using the legacy URL code`
notice to the application log, with the device id.

For each device:

1. Change its script to send the header, as above.
2. Then give the device a new **Code** in the UI and put it in the script, because the old one may be in past
   logs. Pushes are rejected between these two changes.

Once the notice no longer appears, the legacy route can be removed from `routes/web.php`.
