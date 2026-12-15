import test from "node:test";
import assert from "node:assert/strict";

import {
    numericValue,
    validateGrowingInput,
    validPercentage,
    normalizeChecks,
} from "../src/utils/growingAdvisorRules.js";

const form = {
    temperature_c: "25",
    soil_ph: "6.5",
    humidity_percent: "",
    sunlight_hours: "",
    growing_environment: "outdoor",
    month: "6",
};

test("valid growing conditions are normalized", () => {
    const result = validateGrowingInput(form);

    assert.equal(result.valid, true);
    assert.equal(result.provided, 2);

    assert.deepEqual(result.payload, {
        temperature_c: 25,
        soil_ph: 6.5,
        growing_environment: "outdoor",
        month: 6,
    });
});

test("at least two conditions are required", () => {
    assert.equal(validateGrowingInput({
        ...form,
        soil_ph: "",
    }).valid, false);
});

test("zero is a supplied numeric condition", () => {
    const result = validateGrowingInput({
        ...form,
        temperature_c: "0",
    });

    assert.equal(result.valid, true);
    assert.equal(result.payload.temperature_c, 0);
});

test("invalid soil pH is rejected", () => {
    assert.equal(validateGrowingInput({
        ...form,
        soil_ph: "15",
    }).valid, false);
});

test("invalid humidity is rejected", () => {
    assert.equal(validateGrowingInput({
        ...form,
        humidity_percent: "101",
    }).valid, false);
});

test("invalid sunlight is rejected", () => {
    assert.equal(validateGrowingInput({
        ...form,
        sunlight_hours: "25",
    }).valid, false);
});

test("invalid environment is rejected", () => {
    assert.equal(validateGrowingInput({
        ...form,
        growing_environment: "unknown",
    }).valid, false);
});

test("invalid months are rejected", () => {
    for (const month of [0, 13, 1.5, null, true, ""]) {
        assert.equal(validateGrowingInput({
            ...form,
            month,
        }).valid, false);
    }
});

test("invalid values cannot become numeric zero", () => {
    for (const value of [
        null, undefined, true, false,
        [], {}, "", " ", NaN, Infinity,
    ]) {
        assert.equal(numericValue(value), null);
    }
});

test("percentage boundaries are respected", () => {
    assert.equal(validPercentage(0), 0);
    assert.equal(validPercentage(100), 100);
    assert.equal(validPercentage(101), null);
    assert.equal(validPercentage(-1), null);
    assert.equal(validPercentage(null), null);
});

test("recommendation checks preserve missing values", () => {
    assert.deepEqual(normalizeChecks({
        soil_ph: {
            status: "unknown",
            input: 6.5,
            min: null,
            max: null,
        },
    }), [{
        key: "soil_ph",
        status: "unknown",
        input: 6.5,
        min: null,
        max: null,
    }]);
});

test("unsupported recommendation metrics are ignored", () => {
    assert.deepEqual(normalizeChecks({
        unknown_metric: {
            status: "compatible",
        },
    }), []);
});