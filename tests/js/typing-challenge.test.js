import assert from "node:assert/strict";
import { test } from "node:test";
import { advanceCharacters, canStartCourse, secondsLabel } from "../../resources/js/typing-trainer/challenge-state.js";
test("course text scoring preserves spaces Arabic and mistakes",()=>{
 assert.deepEqual(advanceCharacters("ت ن",0,0,"xت ن"),{position:3,keystrokes:4,mistake:""});
 assert.deepEqual(advanceCharacters("a\nb",0,0,"a\nbEXTRA"),{position:3,keystrokes:3,mistake:""});
 assert.deepEqual(advanceCharacters("hello",0,0,"hh"),{position:1,keystrokes:2,mistake:"h"});
});
test("local typing can be restored from stored characters",()=>{
 const first=advanceCharacters("hello",0,0,"hex");
 assert.deepEqual(advanceCharacters("hello",first.position,first.keystrokes,"llo"),advanceCharacters("hello",0,0,"hexllo"));
});
test("course dates are optional and enforce exact closure without approval",()=>{
 const state={status:"published",participant:{finished:false},opens_at:null,closes_at:null};
 const now=Date.parse("2026-12-26T10:00:00Z");
 assert.equal(canStartCourse(state,now),true);
 assert.equal(canStartCourse({...state,participant:null},now),false);
 assert.equal(canStartCourse({...state,participant:{finished:true}},now),false);
 assert.equal(canStartCourse({...state,opens_at:"2026-12-27T10:00:00Z"},now),false);
 assert.equal(canStartCourse({...state,closes_at:"2026-12-26T10:00:00Z"},now),false);
 assert.equal(canStartCourse({...state,status:"closed"},now),false);
});
test("local elapsed clock formats whole seconds",()=>{
 assert.equal(secondsLabel(-2),"00:00");assert.equal(secondsLabel(61.2),"01:01");
});
