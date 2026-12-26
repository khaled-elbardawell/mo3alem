export function uniformIndex(length, randomValues = (values) => crypto.getRandomValues(values)) {
  if (!Number.isSafeInteger(length) || length < 1 || length > 0x100000000) {
    throw new RangeError("The number of participants must be between 1 and 2^32.");
  }

  const range = 0x100000000;
  const cutoff = range - (range % length);
  const value = new Uint32Array(1);

  do {
    randomValues(value);
  } while (value[0] >= cutoff);

  return value[0] % length;
}
