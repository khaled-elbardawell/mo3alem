import assert from "node:assert/strict";
import { createNamesParsingState, finishNamesParsing, parseNamesChunk, parseNamesText, uniqueNames } from "../../resources/js/wheel/names.js";

assert.deepEqual(uniqueNames(["  أحمد  علي ", "أحمد علي", "Sara", "sara", "ليلى"], 2), ["أحمد علي", "Sara"]);

const pasted = parseNamesText("أحمد\nسارة\n أحمد \nليلى\nليلى\nنور", 2, ["سارة"]);
assert.deepEqual(pasted.names, ["أحمد", "ليلى"]);
assert.equal(pasted.duplicates, 3);
assert.equal(pasted.excess, 1);
assert.equal(pasted.total, 6);

const file = createNamesParsingState(2, ["أحمد"]);
parseNamesChunk("أحمد, سا", file);
parseNamesChunk("رة\nنور\tليلى", file);
finishNamesParsing(file);
assert.deepEqual(file.names, ["سارة", "نور"]);
assert.equal(file.duplicates, 1);
assert.equal(file.excess, 1);
