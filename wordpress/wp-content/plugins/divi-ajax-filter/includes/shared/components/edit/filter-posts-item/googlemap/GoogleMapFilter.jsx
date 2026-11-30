import React, { useEffect, useRef, useState } from "react";

export default function GoogleMapFilter({
  radiusLabel,
  num,
  labelCss,
  acfMapFilterName,
  label = "Search By Address",
  acfName = "map_address",
  inline = false,
  dropdown = false,
  dropdownValues = "5,10,25,50,100",
  radiusUnit = "km",
  radiusPlaceholder = "Select radius",
  radiusValue = "",
  addressValue = "",
  onAddressChange,
  onRadiusChange,
}) {
  if (!acfMapFilterName) {
    return (
      <div
        style={{
          color: "white",
          backgroundColor: "#ff2727db",
          padding: "10px",
          borderRadius: "5px",
          textAlign: "center",
          marginBottom: "10px",
        }}
      >
        Error: Please select ACF Field for Map.
      </div>
    );
  }
  const numericRadius = parseInt(radiusValue, 10);
  const addressRef = useRef(null);
  const [lat, setLat] = useState("");
  const [lng, setLng] = useState("");
  const [radius, setRadius] = useState(numericRadius || "");
  useEffect(() => {
    const waitForGoogle = () => {
      if (window.google && window.google.maps && window.google.maps.places) {
        initAutocomplete();
      } else {
        setTimeout(waitForGoogle, 100);
      }
    };

    const initAutocomplete = () => {
      if (!addressRef.current) return;

      const autocomplete = new window.google.maps.places.Autocomplete(addressRef.current, {
        types: ["geocode"],
      });

      autocomplete.addListener("place_changed", () => {
        const place = autocomplete.getPlace();
        if (!place.geometry) return;

        const latitude = place.geometry.location.lat();
        const longitude = place.geometry.location.lng();

        setLat(latitude);
        setLng(longitude);

        onAddressChange?.({
          address: place.formatted_address,
          lat: latitude,
          lng: longitude,
        });
      });
    };

    waitForGoogle();
  }, [onAddressChange]);

  const radiusOptions = dropdownValues
    .split(",")
    .map((v) => v.trim())
    .filter(Boolean)
    .map(Number)
    .sort((a, b) => a - b);

  return (
    <div className="et_pb_contact_field" data-type="address" data-filtertype="input">
    <span className={`et_pb_contact_field_options_title ${labelCss}`}>{label}</span>
    <div className={`et_pb_contact_field_options_wrapper divi-filter-item ${inline=='on' ? "divi-acf-map-inline" : ""}`}>
      {inline === "on" ? (
      <p className="et_pb_contact_field_p" data-type="input" data-filtertype="input" style={{ paddingLeft: 0 }}>
      <label htmlFor={`map_address_${num}`}>
      <input
        id={`map_address_${num}`}
        ref={addressRef}
        type="text"
        name={acfName}
        data-filtertype="address"
        data-name={acfName}
        placeholder="Search By Address..."
        defaultValue={addressValue}
        className="divi-acf divi-filter-item divi-acf-map"
        style={{ width: inline === "on" ? "" : "100%" }}
      />
      <span className="visually-hidden">{label}</span>
      </label>
      <input type="hidden" name={`map_address_lat_${num}`} value={lat} />
      <input type="hidden" name={`map_address_lng_${num}`} value={lng} />
      {dropdown === "on" ? (
        <span
          className="divi-acf-map-inline-radius-wrapper"
          style={{ width: inline === "on" ? "30%" : "100%" }}
        >
          <label
            htmlFor={`map_radius_${num}`}
            className="visually-hidden"
          >
            {radiusPlaceholder}
          </label>
          <select
            id={`map_radius_${num}`}
            className="divi-acf et_pb_contact_select divi-acf-map-radius"
            data-radius-type={radiusUnit}
            data-filtertype="radius"
            data-default-value={radiusValue || ""}
            name="map_radius" 
            value={radius}
            onChange={(e) => {
              setRadius(e.target.value);
              onRadiusChange?.(e.target.value);
            }}
          >
            {radiusPlaceholder && (
              <option value="">{radiusPlaceholder}</option>
            )}
            {radiusOptions.map((val) => (
              <option key={val} value={val}>
                {val} {radiusUnit}
              </option>
            ))}
          </select>
        </span>
      ) : (
        <>
          <label
            htmlFor={`map_radius_${num}`}
            className="visually-hidden"
          >
            {radiusPlaceholder}
          </label>
          <input
            id={`map_radius_${num}`}
            className="divi-acf divi-filter-item divi-acf-map-radius"
            data-radius-type={radiusUnit}
            data-filtertype="radius"
            type="number"
            name="map_radius"
            placeholder={radiusPlaceholder}
            value={radius}
            onChange={(e) => {
              setRadius(e.target.value);
              onRadiusChange?.(e.target.value);
            }}
            style={{ width: "100%" }}
          />
        </>
      )}
      </p>
       ) : (
       <>
       <p className="et_pb_contact_field_p" data-type="input" data-filtertype="input">
       <label htmlFor={`map_address_${num}`}>
      <input
        id={`map_address_${num}`}
        ref={addressRef}
        type="text"
        name={acfName}
        data-filtertype="address"
        data-name={acfName}
        placeholder="Search By Address..."
        defaultValue={addressValue}
        className="divi-acf divi-filter-item divi-acf-map"
        style={{ width: inline === "on" ? "" : "100%" }}
      />
      <span className="visually-hidden">{label}</span>
      </label>
      <input type="hidden" name={`map_address_lat_${num}`} value={lat} />
      <input type="hidden" name={`map_address_lng_${num}`} value={lng} />
      </p>
      <p
          className="et_pb_contact_field_p"
          data-type="input"
          data-filtertype="input"
          style={{ paddingLeft: 0 }}
        >
        <span className="radius_label">{radiusLabel}</span>
      {dropdown === 'on' ? (
        <span
          className="divi-acf-map-inline-radius-wrapper"
          style={{ width: inline === "on" ? "30%" : "100%" }}
        >
          <label
            htmlFor={`map_radius_${num}`}
            className="visually-hidden"
          >
            {radiusPlaceholder}
          </label>
          <select
            id={`map_radius_${num}`}
            className="divi-acf et_pb_contact_select divi-acf-map-radius"
            data-radius-type={radiusUnit}
            data-filtertype="radius"
            data-default-value={radiusValue || ""}
            name="map_radius"
            value={radius}
            onChange={(e) => {
              setRadius(e.target.value);
              onRadiusChange?.(e.target.value);
            }}
          >
            {radiusPlaceholder && (
              <option value="">{radiusPlaceholder}</option>
            )}
            {radiusOptions.map((val) => (
              <option key={val} value={val}>
                {val} {radiusUnit}
              </option>
            ))}
          </select>
        </span>
      ) : (
        <>
          <label
            htmlFor={`map_radius_${num}`}
            className="visually-hidden"
          >
            {radiusPlaceholder}
          </label>
          <input
            id={`map_radius_${num}`}
            className="divi-acf divi-filter-item divi-acf-map-radius"
            data-radius-type={radiusUnit}
            data-filtertype="radius"
            type="number"
            name="map_radius"
            placeholder={radiusPlaceholder}
            value={radius}
            onChange={(e) => {
              setRadius(e.target.value);
              onRadiusChange?.(e.target.value);
            }}
            style={{ width: "100%" }}
          />
        </>
      )}
      </p>
      </>
       )}
    </div>
    </div>
  );
}
