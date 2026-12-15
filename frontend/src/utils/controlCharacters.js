export function hasControlCharacters(value, includeSpace = false) {
    if (typeof value !== "string") {
        return false;
    }

    const maximum = includeSpace ? 32 : 31;

    for (let index = 0; index < value.length; index += 1) {
        const code = value.charCodeAt(index);

        if (code <= maximum || code === 127) {
            return true;
        }
    }

    return false;
}

export function replaceControlCharacters(value, replacement = " ") {
    if (typeof value !== "string") {
        return value;
    }

    let result = "";

    for (let index = 0; index < value.length; index += 1) {
        const code = value.charCodeAt(index);

        result += code <= 31 || code === 127
            ? replacement
            : value[index];
    }

    return result;
}