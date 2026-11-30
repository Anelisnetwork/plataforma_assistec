import React, { useState, useEffect,useRef  } from "react";
import $ from "jquery";
import "ion-rangeslider";
import "ion-rangeslider/css/ion.rangeSlider.min.css";

export default function RangeFilter({
  labelCss,
  num,
  id,
  name,
  label,
  showLabel,
  min = 0,
  max = 100,
  from = 0,
  to = 100,
  step = 1,
  type = "double",
  skin = "flat",
  primaryColor = "#2ea3f2",
  secondaryColor = "#efefef",
  hideMinMax = false,
  hideFromTo = false,
  prettifyEnabled = true,
  prettifySeparator = ",",
  prefix = "",
  postfix = "",
  customValues, // array like [0, 10, 100, 1000]
  breakpoint,
  rangeValues,
  onFinish
}) {
  const inputRef = useRef(null);
   useEffect(() => {
    const $input = $(inputRef.current);
    let rangeMin = min !== undefined ? Number(min) : 0;
    let rangeMax = max !== undefined ? Number(max) : Number(to);

    let rangeFrom = Number(from);
    let rangeTo = Number(to);
    let originMax = rangeMax;
    let rangeBreakpoint = breakpoint;

    if (rangeTo < rangeMin && rangeMax !== "") {
      rangeTo = rangeMax;
    }

    if (rangeFrom > rangeMax || rangeFrom < rangeMin) {
      rangeFrom = rangeMin;
    }

    if (!originMax) {
      originMax = rangeMax = rangeTo;
    }

    if (rangeMax < rangeTo && rangeMax !== "") {
      rangeTo = rangeMax;
    }

    if (rangeMax === "") {
      originMax = rangeMax = rangeTo;
    }

    if (rangeFrom > rangeMax || rangeFrom < rangeMin) {
      rangeFrom = rangeMin;
    }

    if (rangeBreakpoint && rangeBreakpoint >= rangeMax) {
      rangeBreakpoint = "";
    }
    const options = {
      type,
      skin,
      step,
      hide_min_max: hideMinMax=='on',
      hide_from_to: hideFromTo=='on',
      prettify_enabled: prettifyEnabled=='on',
      prettify_separator: prettifySeparator,
      prefix,
      postfix,
      onFinish: (data) => {
        if (onFinish) onFinish(data);
      }
    };
    if (rangeValues === "custom" && customValues) {
      // Convert CSV string → number array
      const valuesArr = typeof customValues === "string"
        ? customValues.split(",").map(v => Number(v.trim()))
        : customValues;

      const rangeCustomMin = Math.min(...valuesArr);
      const rangeCustomMax = Math.max(...valuesArr);

      let newFrom = from;
      let newTo = to;

      // validate "from"
      if (
        newFrom === undefined ||
        newFrom === null ||
        newFrom >= rangeCustomMax ||
        newFrom < rangeCustomMin
      ) {
        newFrom = rangeCustomMin;
      }

      // validate "to"
      if (
        newTo === undefined ||
        newTo === null ||
        newTo > rangeCustomMax ||
        newTo <= rangeCustomMin
      ) {
        newTo = rangeCustomMax;
      }

      options.values = valuesArr;
      options.from = valuesArr.indexOf(newFrom);
      options.to = valuesArr.indexOf(newTo);
    } else {
      options.min = rangeMin;
      options.max = rangeMax;
      options.from = rangeFrom;
      options.to = rangeTo;
    }

    if (breakpoint) {
      options.prettify = (n) => {
        if (n > breakpoint) {
          return prettifyEnabled
            ? breakpoint.toString().replace(/\B(?=(\d{3})+(?!\d))/g, prettifySeparator) + "+"
            : breakpoint + "+";
        }
        return n;
      };
    }
    $input.ionRangeSlider(options);

    return () => {
      $input.data("ionRangeSlider")?.destroy();
    };
  }, [
    min,
    max,
    from,
    to,
    step,
    type,
    skin,
    hideMinMax,
    hideFromTo,
    prettifyEnabled,
    prettifySeparator,
    prefix,
    postfix,
    customValues,
    breakpoint,
    onFinish
  ]);
  return (
    <div className="et_pb_contact_field" id={`range_${id}_${num}`} data-type="range" data-filtertype="range">
      <fieldset>
        {showLabel == "on" && (
        <legend className={`et_pb_contact_field_options_title ${labelCss}`}>{label}</legend>
        )}
        <div className="divi-filter-item" data-filter-option={name}>
          <label className="range-label" title={name} htmlFor={`${id}_${num}`}>
            {/* From input */}
            <input
              ref={inputRef}
              type="text"
              id={`${id}_${num}`}
              className="divi-acf js-range-slider"
              name={`${name}_${num}`}
            />

            <span className="visually-hidden">{label}</span>
          </label>
          <style>
            {`
            #range_${id}_${num} + .irs .irs-bar,
            #range_${id}_${num} + .irs .irs-from,
            #range_${id}_${num} + .irs .irs-to,
            #range_${id}_${num} + .irs .irs-single,
            #range_${id}_${num} + span:not(.irs--sharp) .irs-handle>i:first-child,
            #range_${id}_${num} + .irs--sharp .irs-handle,
            #range_${id}_${num} + .irs-sharp .irs-handle {
              background: ${primaryColor} !important;
            }
            #range_${id}_${num} + .irs--sharp .irs-handle>i:first-child,
            #range_${id}_${num} + .irs-from:before,
            #range_${id}_${num} + .irs-to:before,
            #range_${id}_${num} + .irs-single:before {
              border-top-color: ${primaryColor} !important;
            }
            #range_${id}_${num} + .irs .irs-line,
            #range_${id}_${num} + .irs .irs-min,
            #range_${id}_${num} + .irs .irs-max {
              background: ${secondaryColor} !important;
            }
            #range_${id}_${num} + .irs--round .irs-handle,
            #range_${id}_${num} + .irs--round .irs-handle {
              border-color: ${primaryColor} !important;
            }
          `}
          </style>
        </div>
      </fieldset>
    </div>
  );
}
