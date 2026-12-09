// manage_layout.js (Owner layout editor)
// Requires: #grid, #overlays, toolbar buttons, inspector from manage_layout.php
// restaurantsId is defined in manage_layout.php before this script loads.

let gridRows = 20, gridCols = 20;
let mode = "table"; // table|object|erase|boundary

let boundary = null;        // polygon ที่ปิดรูปแล้ว (array of {x,y})
let boundaryDraft = null;   // polygon ระหว่างวาด/แก้ (array of {x,y})
let items = [];             // โต๊ะ/ออฟเจกต์ (cells: [[x,y],...])

// -------- drag select state for items --------
let isDragging = false;
let dragStart = null;      // {x,y}
let dragEnd = null;        // {x,y}
let dragCells = [];        // [[x,y],...]
let dragValid = true;

// -------- drag node state for boundary --------
let draggingNodeIdx = null;

const overlaysEl = document.getElementById("overlays");
const gridEl = document.getElementById("grid");
const hintEl = document.getElementById("hint");

const btns = {
  boundary: document.getElementById("mode-boundary"),
  table: document.getElementById("mode-table"),
  object: document.getElementById("mode-object"),
  erase: document.getElementById("mode-erase"),
};

// inspector refs
const formEl = document.getElementById("itemForm");
const panelEmptyEl = document.getElementById("panelEmpty");
const editIndexEl = document.getElementById("editIndex");

const fType = document.getElementById("fType");
const fLabel = document.getElementById("fLabel");
const fCapacity = document.getElementById("fCapacity");
const fKind = document.getElementById("fKind");
const fCells = document.getElementById("fCells");
const capField = document.getElementById("capField");
const kindField = document.getElementById("kindField");

const btnApply = document.getElementById("btn-apply");
const btnCancel = document.getElementById("btn-cancel");
const btnDelete = document.getElementById("btn-delete");

let pendingCells = null;   // cells for new item

// ===== Utils =====
function toast(msg){
  if(!hintEl) return;
  hintEl.textContent = msg;
  setTimeout(()=>{ if(hintEl.textContent===msg) hintEl.textContent=""; }, 1600);
}

function setMode(m){
  mode = m;
  Object.entries(btns).forEach(([k,b])=>{
    if(b) b.classList.toggle("active", k===m);
  });
  if(!hintEl) return;
  hintEl.textContent = (m==="boundary")
    ? "คลิกวางจุดรอบร้านให้ครบ • คลิกกลับมาจุดแรกเพื่อปิดรูป"
    : "ลากเพื่อวาง/ขยาย • คลิกของเดิมเพื่อแก้ไข";
}
setMode("table");

function mouseToCell(e){
  const rect = gridEl.getBoundingClientRect();
  const CELL = 34, GAP = 4, PAD = 8;

  const rx = e.clientX - rect.left - PAD;
  const ry = e.clientY - rect.top  - PAD;

  const x = Math.round((rx - CELL/2) / (CELL + GAP)) + 1;
  const y = Math.round((ry - CELL/2) / (CELL + GAP)) + 1;

  if(x<1 || x>gridCols || y<1 || y>gridRows) return null;
  return {x,y};
}

function rectCells(a, b){
  const x1 = Math.min(a.x, b.x), x2 = Math.max(a.x, b.x);
  const y1 = Math.min(a.y, b.y), y2 = Math.max(a.y, b.y);
  const cells=[];
  for(let y=y1; y<=y2; y++){
    for(let x=x1; x<=x2; x++){
      cells.push([x,y]);
    }
  }
  return cells;
}

function uniqueCells(cells){
  const s=new Set(), out=[];
  for(const c of cells){
    const k=c.join(',');
    if(!s.has(k)){ s.add(k); out.push(c); }
  }
  return out;
}

function anyOverlap(a,b){
  const sb=new Set(b.map(p=>p.join(',')));
  return a.some(p=>sb.has(p.join(',')));
}

function cellOccupied(x,y){
  return items.find(it=>it.cells.some(p=>p[0]==x && p[1]==y));
}

function hasCell(it, x, y){
  return it.cells.some(p => p[0] === x && p[1] === y);
}

function areCellsAdjacent(cellsA, cellsB){
  const setB = new Set(cellsB.map(p=>p.join(',')));
  return cellsA.some(([x,y]) =>
    setB.has(`${x+1},${y}`) || setB.has(`${x-1},${y}`) ||
    setB.has(`${x},${y+1}`) || setB.has(`${x},${y-1}`)
  );
}

// ===== Compact encode/decode cells (Step 9 helpers) =====
// รูปแบบเก็บ: [{ y: 5, start: 3, end: 7 }, ...]
function encodeCells(cells) {
  if (!cells || !cells.length) return [];
  const byRow = new Map();

  for (const [x, y] of cells) {
    if (!byRow.has(y)) byRow.set(y, []);
    byRow.get(y).push(x);
  }

  const result = [];
  for (const [y, xs] of byRow.entries()) {
    xs.sort((a, b) => a - b);

    let start = xs[0];
    let prev  = xs[0];

    for (let i = 1; i < xs.length; i++) {
      const x = xs[i];
      if (x === prev + 1) {
        // ยังต่อกันอยู่
        prev = x;
      } else {
        // ปิดช่วงเก่า
        result.push({ y, start, end: prev });
        // เริ่มช่วงใหม่
        start = prev = x;
      }
    }
    // ปิดช่วงสุดท้ายในแถวนี้
    result.push({ y, start, end: prev });
  }
  return result;
}

function decodeCells(encoded) {
  const cells = [];
  if (!encoded) return cells;

  for (const seg of encoded) {
    for (let x = seg.start; x <= seg.end; x++) {
      cells.push([x, seg.y]);
    }
  }
  return cells;
}


// ===== Boundary math =====
function isInsideBoundary(x, y) {
  const poly = (boundaryDraft && boundaryDraft.length >= 3)
    ? boundaryDraft
    : boundary;

  if (!poly || poly.length < 3) return true;

  // ✅ ถ้าอยู่บนเส้นขอบ ให้ถือว่า "นอกขอบ"
  if (pointOnBoundary(poly, x, y)) return false;

  let inside = false;
  for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) {
    const xi = poly[i].x, yi = poly[i].y;
    const xj = poly[j].x, yj = poly[j].y;
    const intersect = ((yi > y) !== (yj > y)) &&
      (x < (xj - xi) * (y - yi) / (yj - yi) + xi);
    if (intersect) inside = !inside;
  }
  return inside;
}


function cellsInsideBoundary(cells){
  return cells.every(([x,y]) => isInsideBoundary(x,y));
}

function anyCellOccupiedByOther(cells, exceptItem=null){
  return cells.some(([x,y])=>{
    const occ = cellOccupied(x,y);
    return occ && occ !== exceptItem;
  });
}

// --- segment intersection for self-intersection check ---
function orient(a, b, c){
  return (b.x - a.x)*(c.y - a.y) - (b.y - a.y)*(c.x - a.x);
}
function onSegment(a,b,p){
  return Math.min(a.x,b.x) <= p.x && p.x <= Math.max(a.x,b.x) &&
         Math.min(a.y,b.y) <= p.y && p.y <= Math.max(a.y,b.y);
}
function segmentsIntersect(a,b,c,d){
  const o1 = orient(a,b,c);
  const o2 = orient(a,b,d);
  const o3 = orient(c,d,a);
  const o4 = orient(c,d,b);

  if (o1 === 0 && onSegment(a,b,c)) return true;
  if (o2 === 0 && onSegment(a,b,d)) return true;
  if (o3 === 0 && onSegment(c,d,a)) return true;
  if (o4 === 0 && onSegment(c,d,b)) return true;

  return (o1 > 0) !== (o2 > 0) && (o3 > 0) !== (o4 > 0);
}

// true ถ้าจุด (x,y) อยู่ "บนเส้นขอบ" ของ polygon
function pointOnBoundary(poly, x, y){
  if(!poly || poly.length < 2) return false;
  const p = {x, y};
  const n = poly.length;
  for(let i=0;i<n;i++){
    const a = poly[i];
    const b = poly[(i+1)%n];
    if(orient(a,b,p) === 0 && onSegment(a,b,p)){
      return true;
    }
  }
  return false;
}

function hasSelfIntersection(poly){
  if(!poly || poly.length < 4) return false;
  const n = poly.length;
  for(let i=0;i<n;i++){
    const a = poly[i];
    const b = poly[(i+1)%n];
    for(let j=i+1;j<n;j++){
      const c = poly[j];
      const d = poly[(j+1)%n];
      // skip adjacent / same edges
      if (i === j) continue;
      if ((i+1)%n === j) continue;
      if (i === (j+1)%n) continue;
      if (segmentsIntersect(a,b,c,d)) return true;
    }
  }
  return false;
}
function validateBoundary(poly){
  if (!poly || poly.length < 3){
    return {ok:false, msg:"ต้องมีอย่างน้อย 3 จุด"};
  }
  // no consecutive duplicates
  for(let i=0;i<poly.length;i++){
    const p=poly[i], q=poly[(i+1)%poly.length];
    if(p.x===q.x && p.y===q.y){
      return {ok:false, msg:"มีจุดซ้ำติดกัน"};
    }
  }
  if (hasSelfIntersection(poly)){
    return {ok:false, msg:"เส้นขอบไขว้กันเอง"};
  }
  for(const p of poly){
    if(p.x<1 || p.x>gridCols || p.y<1 || p.y>gridRows){
      return {ok:false, msg:"มีจุดอยู่นอกกริด"};
    }
  }
  return {ok:true, msg:"ok"};
}

// ===== NEW: boundary edge cells (prevent placing on boundary line) =====
function bresenhamCells(p0, p1){
  // return list of grid cells along segment between two points (inclusive)
  let x0=p0.x, y0=p0.y, x1=p1.x, y1=p1.y;
  const cells=[];
  const dx=Math.abs(x1-x0), dy=Math.abs(y1-y0);
  const sx=(x0<x1)?1:-1, sy=(y0<y1)?1:-1;
  let err=dx-dy;
  while(true){
    cells.push([x0,y0]);
    if(x0===x1 && y0===y1) break;
    const e2=2*err;
    if(e2>-dy){ err-=dy; x0+=sx; }
    if(e2< dx){ err+=dx; y0+=sy; }
  }
  return cells;
}

function getBoundaryEdgeSet(poly){
  const set=new Set();
  if(!poly || poly.length<2) return set;
  for(let i=0;i<poly.length;i++){
    const a=poly[i];
    const b=poly[(i+1)%poly.length];
    for(const [x,y] of bresenhamCells(a,b)){
      set.add(`${x},${y}`);
    }
  }
  return set;
}

function cellsTouchBoundary(cells){
  const poly = boundaryDraft || boundary;
  if(!poly || poly.length<2) return false;
  const edgeSet = getBoundaryEdgeSet(poly);
  return cells.some(([x,y])=>edgeSet.has(`${x},${y}`));
}

// ===== Render =====
function buildGrid(){
  gridEl.style.gridTemplateColumns = `repeat(${gridCols}, 34px)`;

  const svg = document.getElementById("boundaryLines");
  const ov  = overlaysEl;

  gridEl.innerHTML = "";

  if (svg){
    svg.setAttribute("width","100%");
    svg.setAttribute("height","100%");
    gridEl.appendChild(svg);
  }
  if (ov) gridEl.appendChild(ov);

  for(let y=1; y<=gridRows; y++){
    for(let x=1; x<=gridCols; x++){
      const cell = document.createElement("div");
      cell.className = "cell";
      cell.dataset.x = x;
      cell.dataset.y = y;
      gridEl.appendChild(cell);
    }
  }
  render();
}

function render() {
  const cells = gridEl.querySelectorAll(".cell");

  cells.forEach(c => {
    const x = +c.dataset.x, y = +c.dataset.y;
    c.className = "cell";

    if (!isInsideBoundary(x, y)) {
      c.classList.add("outside");
      return;
    }

    let occ = null;
    for (const it of items) {
      if (it.cells.some(p => p[0] == x && p[1] == y)) {
        occ = it; break;
      }
    }
    if (occ) {
      c.classList.add(occ.type);
      c.classList.add("in-item");

      const up    = hasCell(occ, x, y-1);
      const down  = hasCell(occ, x, y+1);
      const left  = hasCell(occ, x-1, y);
      const right = hasCell(occ, x+1, y);

      if (!up && !left)  c.classList.add("round-tl");
      if (!up && !right) c.classList.add("round-tr");
      if (!down && !left)  c.classList.add("round-bl");
      if (!down && !right) c.classList.add("round-br");
    }
  });

  // preview drag selection
  if (isDragging && dragCells.length) {
    dragCells.forEach(([x, y]) => {
      const cc = gridEl.querySelector(`.cell[data-x="${x}"][data-y="${y}"]`);
      if (cc) cc.classList.add(dragValid ? "preview" : "preview-invalid");
    });
  }

  // preview boundary points
  if (mode === "boundary" && boundaryDraft && boundaryDraft.length) {
    boundaryDraft.forEach(pt => {
      const cc = gridEl.querySelector(`.cell[data-x="${pt.x}"][data-y="${pt.y}"]`);
      if (cc) cc.classList.add("selected");
    });
  }

  renderOverlays();
  renderBoundaryLines();
}

function renderOverlays(){
  if(!overlaysEl) return;
  overlaysEl.innerHTML = "";

  const CELL = 34;
  const GAP  = 4;

  items.forEach(it=>{
    if(!it.cells || !it.cells.length) return;

    const xs = it.cells.map(c=>c[0]);
    const ys = it.cells.map(c=>c[1]);
    const minX = Math.min(...xs), maxX = Math.max(...xs);
    const minY = Math.min(...ys), maxY = Math.max(...ys);

    const left = (minX-1) * (CELL + GAP);
    const top  = (minY-1) * (CELL + GAP);
    const width  = (maxX-minX+1)*CELL + (maxX-minX)*GAP;
    const height = (maxY-minY+1)*CELL + (maxY-minY)*GAP;

    const d = document.createElement("div");
    d.className = `item-overlay ${it.type}`;
    d.style.left = left + "px";
    d.style.top  = top  + "px";
    d.style.width  = width  + "px";
    d.style.height = height + "px";

    overlaysEl.appendChild(d);
  });
}

function renderBoundaryLines(){
  const svg = document.getElementById("boundaryLines");
  if (!svg) return;

  gridEl.querySelectorAll(".boundary-node").forEach(n => n.remove());
  svg.innerHTML = "";

  const pts = (boundaryDraft && boundaryDraft.length) ? boundaryDraft : boundary;
  if (!pts || pts.length < 2) return;

  const CELL = 34, GAP = 4, PAD = 8;

  const W = PAD*2 + gridCols*CELL + (gridCols-1)*GAP;
  const H = PAD*2 + gridRows*CELL + (gridRows-1)*GAP;
  svg.setAttribute("viewBox", `0 0 ${W} ${H}`);
  svg.setAttribute("width", W);
  svg.setAttribute("height", H);
  svg.style.overflow = "visible";

  const list = (!boundaryDraft && boundary && boundary.length >= 3)
    ? [...pts, pts[0]]
    : pts;

  const poly = document.createElementNS("http://www.w3.org/2000/svg", "polyline");
  poly.setAttribute("fill", "none");
  poly.setAttribute("stroke", "#ffb020");
  poly.setAttribute("stroke-width", "3");
  poly.setAttribute("stroke-linejoin", "round");

  const pointsStr = list.map(p => {
    const px = PAD + (p.x - 1) * (CELL + GAP) + CELL/2;
    const py = PAD + (p.y - 1) * (CELL + GAP) + CELL/2;
    return `${px},${py}`;
  }).join(" ");

  poly.setAttribute("points", pointsStr);
  svg.appendChild(poly);

  if (mode === "boundary") {
    pts.forEach((p, i) => {
      const px = PAD + (p.x - 1) * (CELL + GAP) + CELL/2;
      const py = PAD + (p.y - 1) * (CELL + GAP) + CELL/2;

      const node = document.createElement("div");
      node.className = "boundary-node";
      node.style.left = px + "px";
      node.style.top  = py + "px";
      node.dataset.idx = i;

      gridEl.appendChild(node);
    });
  }
}

// ===== Inspector =====
function openInspectorForNew(type, cells){
  pendingCells = cells;
  editIndexEl.value = -1;

  fType.value = type;
  fLabel.value = "";
  fCapacity.value = "";
  fKind.value = "pillar";
  fCells.textContent = cells.map(c=>`(${c[0]},${c[1]})`).join(" ");

  if(type==="table"){
    capField.style.display="";
    kindField.style.display="none";
  }else{
    capField.style.display="none";
    kindField.style.display="";
  }

  panelEmptyEl.style.display="none";
  formEl.style.display="grid";
}

function openInspectorForEdit(index){
  const it = items[index];
  pendingCells = null;
  editIndexEl.value = index;

  fType.value = it.type;
  fLabel.value = it.label;
  fCapacity.value = it.capacity ?? "";
  fKind.value = it.object_kind ?? "pillar";
  fCells.textContent = it.cells.map(c=>`(${c[0]},${c[1]})`).join(" ");

  if(it.type==="table"){
    capField.style.display="";
    kindField.style.display="none";
  }else{
    capField.style.display="none";
    kindField.style.display="";
  }

  panelEmptyEl.style.display="none";
  formEl.style.display="grid";
}

function closeInspector(){
  pendingCells = null;
  formEl.style.display="none";
  panelEmptyEl.style.display="block";
  editIndexEl.value = -1;
}
btnCancel.onclick = closeInspector;

btnApply.onclick = ()=>{
  const type = fType.value;
  const label = fLabel.value.trim();
  if(!label){ toast("กรุณาใส่ชื่อ"); return; }

  const idx = +editIndexEl.value;

  if(type==="table"){
    const cap = +fCapacity.value;
    if(!cap || cap<=0){ toast("ที่นั่งต้องมากกว่า 0"); return; }
    if(items.some((it,i)=>it.type==="table" && it.label===label && i!==idx)){
      toast("ชื่อโต๊ะซ้ำ"); return;
    }
    if(idx===-1){
      items.push({type, label, capacity:cap, object_kind:null, cells:pendingCells});
    }else{
      items[idx].label = label;
      items[idx].capacity = cap;
    }
  }else{
    const kind = fKind.value;
    if(idx===-1){
      items.push({type, label, capacity:null, object_kind:kind, cells:pendingCells});
    }else{
      items[idx].label = label;
      items[idx].object_kind = kind;
    }
  }

  closeInspector();
  render();
};

btnDelete.onclick = ()=>{
  const idx = +editIndexEl.value;
  if(idx===-1){ toast("ยังไม่ได้เลือกไอเท็ม"); return; }
  items.splice(idx,1);
  closeInspector();
  render();
};

// ===== Placement / Erase / Boundary draw =====
function eraseAt(x,y){
  items = items.filter(it=> !it.cells.some(p=>p[0]==x && p[1]==y));
  closeInspector();
}

function handleDropSelection(cells){
  const hitItems = new Set();
  cells.forEach(([x,y])=>{
    const occ = cellOccupied(x,y);
    if(occ) hitItems.add(occ);
  });

  if(hitItems.size===1){
    const target = [...hitItems][0];
    if(target.type === mode){
      if(areCellsAdjacent(target.cells, cells) || anyOverlap(target.cells,cells)){
        target.cells = uniqueCells([...target.cells, ...cells]);
        const idx = items.indexOf(target);
        openInspectorForEdit(idx);
        return;
      }
    }
  }

  openInspectorForNew(mode, cells);
}

// --- mouse down on grid (either boundary click or start drag items) ---
gridEl.addEventListener("mousedown",(e)=>{
  if (e.target.closest(".boundary-node")) return;

  const cell=e.target.closest(".cell");
  if(!cell) return;
  const x=+cell.dataset.x, y=+cell.dataset.y;

  if (mode === "boundary") {
    if (!boundaryDraft) boundaryDraft = boundary ? boundary.slice() : [];

    // กันกดซ้ำจุดเดิมติดๆกัน
    const last = boundaryDraft[boundaryDraft.length-1];
    if(last && last.x===x && last.y===y) return;

    boundaryDraft.push({ x, y });

    // ปิดรูปเมื่อคลิกกลับมาจุดแรก
    const first = boundaryDraft[0];
    if(boundaryDraft.length >= 3 && first.x===x && first.y===y){
      boundaryDraft.pop(); // เอาจุดซ้ำออก
      if(hasSelfIntersection(boundaryDraft)){
        toast("ขอบร้านตัดกันเอง ❌ ลองวาดใหม่");
        return;
      }
      boundary = boundaryDraft.slice();
      boundaryDraft = null;
      render();
      toast("ปิดขอบร้านแล้ว ✅");
      return;
    }

    render();
    return;
  }

  if(mode==="erase"){
    eraseAt(x,y); render();
    return;
  }

  isDragging = true;
  dragStart = {x,y};
  dragEnd = {x,y};
  dragCells = [[x,y]];
  dragValid = true;
  render();
});

gridEl.addEventListener("mousemove",(e)=>{
  if(!isDragging) return;
  const cell=e.target.closest(".cell"); if(!cell) return;
  const x=+cell.dataset.x, y=+cell.dataset.y;

  dragEnd = {x,y};
  dragCells = rectCells(dragStart, dragEnd);

  // ✅ เพิ่มเงื่อนไข "ห้ามทับเส้นขอบ"
  dragValid =
    cellsInsideBoundary(dragCells) &&
    !cellsTouchBoundary(dragCells) &&
    !anyCellOccupiedByOther(dragCells);

  render();
});

window.addEventListener("mouseup",()=>{
  if(!isDragging) return;
  isDragging = false;

  if(!dragCells.length || !dragValid){
    dragCells=[]; render(); return;
  }

  handleDropSelection(dragCells);
  dragCells=[];
  render();
});

// ===== Drag boundary nodes =====
gridEl.addEventListener("mousedown", (e) => {
  const node = e.target.closest(".boundary-node");
  if (!node) return;
  if (mode !== "boundary") return;

  if (!boundaryDraft && boundary) boundaryDraft = boundary.slice();
  draggingNodeIdx = +node.dataset.idx;
  e.preventDefault();
});

window.addEventListener("mousemove", (e) => {
  if (draggingNodeIdx === null) return;
  if (!boundaryDraft) return;

  const pos = mouseToCell(e);
  if (!pos) return;

  boundaryDraft[draggingNodeIdx] = pos;
  render();
});

window.addEventListener("mouseup", () => {
  if (draggingNodeIdx === null) return;
  draggingNodeIdx = null;

  if (boundaryDraft && boundaryDraft.length >= 3) {
    if(hasSelfIntersection(boundaryDraft)){
      toast("รูปขอบร้านไขว้กันเอง ❌ ย้ายจุดใหม่");
      return;
    }
    boundary = boundaryDraft.slice();
    boundaryDraft = null;
  }
  render();
});

// รวม layout ในรูปแบบที่พร้อมบีบอัด (Step 9)
function serializeLayout() {
  // boundary แบบ compact (array ของ [x,y])
  const boundaryFlat = boundary
    ? boundary.map(p => [p.x, p.y])
    : null;

  // items แบบ compact (ใช้ encodeCells)
  const itemsCompact = items.map(it => ({
    type: it.type,
    label: it.label,
    capacity: it.capacity,
    object_kind: it.object_kind,
    cells_compact: encodeCells(it.cells)
  }));

  return {
    restaurants_id: restaurantsId,
    grid_rows: gridRows,
    grid_cols: gridCols,

    // ของเดิม (ให้ backend ปัจจุบันใช้ต่อได้)
    boundary,   // [{x,y},...]
    items,      // { cells:[[x,y],...] }

    // ของใหม่ (compact) เผื่อ backend v2 อยากใช้
    boundary_flat: boundaryFlat,
    items_compact: itemsCompact
  };
}


// ===== SAVE / PUBLISH =====
async function saveDraft(){
  const payload = serializeLayout();   // 👈 ใช้ helper ใหม่

  const res = await fetch(`layout_owner_api.php?action=save_draft`, {
    method:"POST",
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify(payload)
  });
  const data = await res.json();
  toast("Save draft แล้ว ✅");
  return data;
}

async function publish(){
  if (!boundary || boundary.length < 3){
    toast("ยังไม่ได้ปิดขอบร้าน");
    return;
  }

  const check = validateBoundary(boundary);
  if (!check.ok){
    toast("Publish ไม่ได้: " + check.msg);
    return;
  }

  await saveDraft();
  const res = await fetch(`layout_owner_api.php?action=publish`, {
    method:"POST",
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({restaurants_id: restaurantsId})
  });
  const data = await res.json();
  toast("Publish แล้ว ✅ เวอร์ชัน " + data.version);
  return data;
}


document.getElementById("btn-save").onclick=saveDraft;
document.getElementById("btn-publish").onclick=publish;

btns.boundary.onclick=()=>setMode("boundary");
btns.table.onclick=()=>setMode("table");
btns.object.onclick=()=>setMode("object");
btns.erase.onclick=()=>setMode("erase");

document.getElementById("boundary-undo").addEventListener("click", (e) => {
  e.preventDefault();
  if (mode !== "boundary") setMode("boundary");

  if (!boundaryDraft && boundary) boundaryDraft = boundary.slice();

  if (boundaryDraft && boundaryDraft.length > 0) {
    boundaryDraft.pop();
    if (boundaryDraft.length < 3) boundary = null;
    render();
  }
});

document.getElementById("boundary-reset").addEventListener("click", (e) => {
  e.preventDefault();
  if (mode !== "boundary") setMode("boundary");

  boundaryDraft = null;
  boundary = null;
  render();
});

// ===== Load layout =====
async function loadLayout(){
  const res = await fetch(`layout_owner_api.php?action=load&restaurants_id=${restaurantsId}`);
  const data = await res.json();

  if(data.layout){
    gridRows = +data.layout.grid_rows;
    gridCols = +data.layout.grid_cols;

    // boundary: รองรับทั้งแบบ [{x,y}] และ [[x,y]]
    const b = data.layout.boundary_json ?? data.layout.boundary_flat;
    if (Array.isArray(b) && b.length) {
      if (Array.isArray(b[0])) { // [[x,y],...]
        boundary = b.map(([x,y]) => ({x,y}));
      } else if (b[0].x !== undefined) {
        boundary = b; // [{x,y},...]
      }
    }

    items = data.items.map(it => {
      let cells = [];

      // ถ้าในอนาคต backend เก็บแบบ compact → decode
      if (it.cells_compact) {
        cells = decodeCells(it.cells_compact);
      } else if (it.cells_json) {
        cells = it.cells_json;
      }

      return {
        type: it.type,
        label: it.label,
        capacity: it.capacity ? +it.capacity : null,
        object_kind: it.object_kind,
        cells
      };
    });
  }
  buildGrid();
}

loadLayout();
