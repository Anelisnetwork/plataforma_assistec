import React, { useState, useEffect,useRef  } from "react";
import SelectFilter from "./select/SelectFilter";
import RadioFilter from "./radio/RadioFilter";
import SwatchFilter from "./swatch/SwatchFilter";
import DateFilter from "./date/DateFilter";
import RangeFilter from "./number/RangeFilter";
import SearchFilter from "./search/SearchFilter";
import GoogleMapFilter from "./googlemap/GoogleMapFilter";
import ProductRatingFilter from "./rating/ProductRatingFilter";

const FilterRenderer = ({collapsibleCategories, disableParentFilter, subCatEnableAll, catDisplay, catParentTerm, disableHierarchical, subCatIdentification, subCatPrefix, subCatIndent, trueText, falseText, rangeType, acfMapFilterName, radiusUnit, radiusPlaceholder,radiusValue, acfMapFilterInline, acfMapFilterDropdown,acfMapFilterDropdownValues, dateSingle, dateFormat, datePlaceholder,dateDisable, dateLocale, primaryColor, secondaryColor, hideMinMaxLabels, hideFromToLabels, rangeValues, fromNumber, toNumber, customValues, breakPointer, rangeStep, prettify, prettifySeparator, rangePrefix, rangeSuffix, rangeAppearance, swatches, showLabel, typingDelay, searchPlaceholder, makeNumber, swatchEnableName, displayCurrentTermsOnly, hideAll, maxHeight, filterLimitHeight, filterLimitClass, radioStyle, diviStyle, showAll, allLabel, allImage, appearance, customLabel, labelCss, num, showEmptyOptions, attrfilterCount, firstOptionText, enableSelect2, filter }) => {
  const { radiusLabel, apiKey, acfType, min, max, filterName, acfName,productAttribute, exclude, include, terms, taxonomyType, catParentData, label, filtertype, radioSelectType, catKey, name, id, type, options, value, onChange } = filter;
  const displayLabel = customLabel || label;
  const [range, setRange] = useState({ from: fromNumber, to: toNumber });

  switch (type) {
    case "select":
      return <SelectFilter
              showLabel={showLabel}
              label={displayLabel}
              name={name}
              id={id}
              num={num}
              catKey={catKey}
              showEmptyOptions={showEmptyOptions}
              attrfilterCount={attrfilterCount}
              labelCss={labelCss}
              options={options}
              value={value}
              placeholder={firstOptionText}  
              enableSelect2={enableSelect2}
              filtertype={filtertype}
              acfType={acfType}
              trueText={trueText}
              falseText={falseText}
              onChange={onChange} />;
              
    case "radio":
      return <RadioFilter
              collapsibleCategories={collapsibleCategories}
              disableParentFilter={disableParentFilter}
              subCatEnableAll={subCatEnableAll}
              catDisplay={catDisplay}
              catParentTerm={catParentTerm}
              disableHierarchical={disableHierarchical}
              subCatIdentification={subCatIdentification}
              subCatPrefix={subCatPrefix}
              subCatIndent={subCatIndent}
              placeholder={firstOptionText}
              filterName={filterName}
              type={type}
              acfName={acfName}
              labelCss={labelCss}
              swatches={swatches}
              showLabel={showLabel}
              appearance={appearance}
              label={displayLabel} 
              radioSelectType={radioSelectType}
              name={name}
              options={options} 
              value={value} 
              onChange={onChange}
              showAll={showAll}
              allLabel={allLabel} 
              allImage={allImage}
              diviStyle={diviStyle}
              radioStyle={radioStyle}
              showEmptyOptions={showEmptyOptions}
              filterLimitClass={filterLimitClass}
              filterLimitHeight={filterLimitHeight}
              maxHeight={maxHeight}
              catKey={catKey}
              attrfilterCount={attrfilterCount}
              catParentData={catParentData}
              hideAll={hideAll}
              displayCurrentTermsOnly={displayCurrentTermsOnly}
              num={num}
              swatchEnableName={swatchEnableName}
              />;

    case "swatch":
      return <SwatchFilter 
              productAttribute={productAttribute} 
              label={displayLabel}
              showLabel={showLabel}
              name={name} 
              taxonomyType={taxonomyType} 
              terms={terms} 
              value={value} 
              exclude={exclude} 
              include={include} 
              select2={enableSelect2} 
              placeholder={firstOptionText} 
              num={num} 
              radioStyle={radioStyle} />;

    case "date":
      return <DateFilter 
              label={displayLabel}
              showLabel={showLabel}
              acfType={acfType}
              acfName={acfName}
              num={num}
              single={dateSingle}
              format={dateFormat}
              placeholder={datePlaceholder}
              disableDates={dateDisable}
              locale={dateLocale}
              value={value} 
              onChange={onChange} />;

    case "number":
      return <RangeFilter
              labelCss={labelCss}
              num={num}
              id={id}
              name={name}
              label={displayLabel}
              showLabel={showLabel}
              min={min}
              max={max}
              from={fromNumber}
              to={toNumber}
              step={rangeStep}
              type={rangeType}
              skin={rangeAppearance}
              hideMinMax={hideMinMaxLabels}
              hideFromTo={hideFromToLabels}
              prettifyEnabled={prettify}
              prettifySeparator={prettifySeparator}
              prefix={rangePrefix}
              postfix={rangeSuffix}
              customValues={customValues}
              breakpoint={breakPointer}
              rangeValues={rangeValues}
              primaryColor={primaryColor}
              secondaryColor={secondaryColor}
              onFinish={(data) => setRange({ from: data.from, to: data.to })}
            />;
    
    case "search":
      return <SearchFilter 
              showLabel={showLabel} 
              num={num} 
              isNumberInput={makeNumber} 
              customLabel={displayLabel} 
              searchPlaceholder={searchPlaceholder} 
              typingDelay={typingDelay} 
              initialValue=""/>;
    case "map":
      return <GoogleMapFilter
              radiusLabel={radiusLabel}
              num={num}
              labelCss={labelCss}
              acfMapFilterName={acfMapFilterName}
              label={displayLabel}
              acfName={acfName}
              inline={acfMapFilterInline}
              dropdown={acfMapFilterDropdown}
              dropdownValues={acfMapFilterDropdownValues}
              radiusUnit={radiusUnit}
              radiusPlaceholder={radiusPlaceholder}
              radiusValue={radiusValue}
              onAddressChange={(data) => console.log("Address:", data)}
              onRadiusChange={(value) => console.log("Radius:", value)}
            />
    case "rating":
        if (swatches === 'on') {
          return (
            <ProductRatingFilter
              label={displayLabel}
              showLabel={showLabel}
              labelCss={labelCss}
              num={num}
              queryVar=""
              radioSelect="radio"
              terms={[0, 1, 2, 3, 4, 5]}
              excludeOptions={exclude}
              includeOptions={include}
              swatches={swatches}
            />
          );
        }

        return (
          <SelectFilter
            showLabel={showLabel}
            label={displayLabel}
            name={name}
            id={id}
            num={num}
            catKey={catKey}
            showEmptyOptions={showEmptyOptions}
            attrfilterCount={attrfilterCount}
            labelCss={labelCss}
            options={options}
            value={value}
            placeholder={firstOptionText}
            enableSelect2={enableSelect2}
            filtertype={filtertype}
            onChange={onChange}
          />
        );

    default:
      return <div dangerouslySetInnerHTML={{ __html: filter }}/>;
  }
};

export default FilterRenderer;
