import assert from "node:assert/strict";
import { uniformIndex } from "../../resources/js/wheel/selection.js";

assert.equal(uniformIndex(1, (values) => { values[0] = 0xffffffff; }), 0);
assert.equal(uniformIndex(3, (values) => { values[0] = 4; }), 1);

let draws = 0;
assert.equal(uniformIndex(3, (values) => {
  values[0] = draws++ === 0 ? 0xffffffff : 5;
}), 2);
assert.equal(draws, 2);
assert.throws(() => uniformIndex(0), RangeError);
