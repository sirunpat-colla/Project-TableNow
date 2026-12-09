// booking_customer.js
// หน้า customer: อ่าน layout จาก owner แล้วให้ลูกค้าเลือกโต๊ะ + ลากดูแปลนได้

let gridRows = 20, gridCols = 20;
let boundary = null;
let items = [];

// geometry ต้องตรงกับฝั่ง owner
const CELL_SIZE = 34;
const CELL_GAP  = 4;
const GRID_PAD  = 8;

const gridEl    = document.getElementById("grid");
const tooltipEl = document.getElementById("tooltip");
const hintEl    = document.getElementById("hint");

// form ด้านขวา
const inputItemId = document.getElementById("item_id");
const inputLabel  = document.getElementById("table_label");
const miniInfo    = document.getElementById("miniInfo");

// element สำหรับลากเลื่อนแปลน
const scrollEl = document.getElementById("layoutScroll");

let selectedItemId = (typeof initialSelectedItemId !== "undefined") ? initialSelectedItemId : null;


function toast(msg){
  if(!hintEl) return;
  hintEl.textContent = msg;
  setTimeout(()=>{
    if(hintEl.textContent === msg) hintEl.textContent = "";
  }, 1500);
}

/* ---------------- boundary helper ---------------- */

function orient(a, b, c){
  return (b.x - a.x)*(c.y - a.y) - (b.y - a.y)*(c.x - a.x);
}
function onSegment(a,b,p){
  return Math.min(a.x,b.x) <= p.x && p.x <= Math.max(a.x,b.x) &&
         Math.min(a.y,b.y) <= p.y && p.y <= Math.max(a.y,b.y);
}
function pointOnBoundary(poly, x, y){
  if(!poly || poly.length < 2) return false;
  const p={x,y};
  const n=poly.length;
  for(let i=0;i<n;i++){
    const a=poly[i], b=poly[(i+1)%n];
    if(orient(a,b,p)===0 && onSegment(a,b,p)) return true;
  }
  return false;
}
function isInsideBoundary(x,y){
  const poly = boundary;
  if(!poly || poly.length<3) return true;
  if(pointOnBoundary(poly,x,y)) return false;

  let inside=false;
  for(let i=0,j=poly.length-1;i<poly.length;j=i++){
    const xi=poly[i].x, yi=poly[i].y;
    const xj=poly[j].x, yj=poly[j].y;
    const intersect=((yi>y)!==(yj>y)) &&
      (x < (xj-xi)*(y-yi)/(yj-yi)+xi);
    if(intersect) inside=!inside;
  }
  return inside;
}

/* ---------------- grid render ---------------- */

function buildGrid(){
  if(!gridEl) return;

  gridEl.style.gridTemplateColumns = `repeat(${gridCols}, ${CELL_SIZE}px)`;
  gridEl.innerHTML = "";

  // SVG boundary (ซ่อนไว้ฝั่งลูกค้า)
  const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  svg.id = "boundaryLines";
  svg.setAttribute("width","100%");
  svg.setAttribute("height","100%");
  gridEl.appendChild(svg);

  for(let y=1;y<=gridRows;y++){
    for(let x=1;x<=gridCols;x++){
      const cell=document.createElement("div");
      cell.className="cell";
      cell.dataset.x=x;
      cell.dataset.y=y;
      gridEl.appendChild(cell);
    }
  }
  render();
}

function render(){
  if(!gridEl) return;
  const cells = gridEl.querySelectorAll(".cell");

  cells.forEach(c=>{
    const x=+c.dataset.x, y=+c.dataset.y;
    c.className="cell";
    if(!isInsideBoundary(x,y)){
      c.classList.add("outside");
      return;
    }

    const occ = items.find(it=>it.cells.some(p=>p[0]==x && p[1]==y));
    if(!occ) return;

    c.classList.add("in-item");
    c.classList.add(occ.type); // "table" หรือ "object"

    if(occ.type==="table"){
      if(bookedItemIds.includes(occ.item_id)) c.classList.add("booked");
      if(selectedItemId===occ.item_id)        c.classList.add("selected");
    }else{
      c.classList.add("obj");
    }
  });

  renderBoundaryLines();
  renderObjectBlocks();
  renderTableBlocks();
}

/* ---------------- boundary lines (ไม่แสดง) ---------------- */

function renderBoundaryLines(){
  const svg = document.getElementById("boundaryLines");
  if(!svg) return;
  svg.innerHTML = "";
}

/* ---------------- object label (เวที / ทางเข้า) ---------------- */

function renderObjectBlocks(){
  // ลบ label เก่า
  gridEl.querySelectorAll(".obj-label").forEach(n => n.remove());

  const CELL = CELL_SIZE, GAP = CELL_GAP, PAD = GRID_PAD;

  items
    .filter(it => it.type === "object")
    .forEach(it => {
      const xs = it.cells.map(c => c[0]);
      const ys = it.cells.map(c => c[1]);
      const minX = Math.min(...xs), maxX = Math.max(...xs);
      const minY = Math.min(...ys), maxY = Math.max(...ys);

      const width  = (maxX - minX + 1) * CELL + (maxX - minX) * GAP;
      const height = (maxY - minY + 1) * CELL + (maxY - minY) * GAP;

      const centerX = GRID_PAD + (minX - 1) * (CELL + GAP) + width  / 2;
      const centerY = GRID_PAD + (minY - 1) * (CELL + GAP) + height / 2;

      const d = document.createElement("div");
      d.className = "obj-label";
      d.style.left = centerX + "px";
      d.style.top  = centerY + "px";
      d.textContent = it.label || it.object_kind || "object";
      gridEl.appendChild(d);
    });
}

/* ---------------- table blocks (ก้อนเดียว) ---------------- */

function renderTableBlocks(){
  gridEl.querySelectorAll(".table-block").forEach(n => n.remove());

  const CELL = CELL_SIZE, GAP = CELL_GAP, PAD = GRID_PAD;

  items
    .filter(it => it.type === "table")
    .forEach(it => {
      const xs = it.cells.map(c => c[0]);
      const ys = it.cells.map(c => c[1]);
      const minX = Math.min(...xs), maxX = Math.max(...xs);
      const minY = Math.min(...ys), maxY = Math.max(...ys);

      const width  = (maxX - minX + 1) * CELL + (maxX - minX) * GAP;
      const height = (maxY - minY + 1) * CELL + (maxY - minY) * GAP;

      const left = PAD + (minX - 1) * (CELL + GAP);
      const top  = PAD + (minY - 1) * (CELL + GAP);

      const d = document.createElement("div");
      d.className = "table-block";
      d.style.left   = left + "px";
      d.style.top    = top  + "px";
      d.style.width  = width + "px";
      d.style.height = height + "px";

      let stateClass = "free";
      if (bookedItemIds.includes(it.item_id)) stateClass = "booked";
      if (selectedItemId === it.item_id)      stateClass = "selected";
      d.classList.add(stateClass);

      gridEl.appendChild(d);
    });
}

/* ---------------- selection + tooltip ---------------- */

function cellToItem(x,y){
  return items.find(it=>it.cells.some(p=>p[0]==x && p[1]==y));
}

function showTooltip(it, pageX, pageY){
  if(!tooltipEl) return;

  let html = "";
  if(it.type==="table"){
    const cap = it.capacity ?? "-";
    html += `<b>โต๊ะ ${it.label}</b><br>นั่งได้ไม่เกิน ${cap} คน`;

    if(bookedItemIds.includes(it.item_id)){
      const info = bookedInfo[it.item_id];
      if(info){
        html += `<br><span class="muted">จองถึง ${info.end} • ว่างประมาณ ${info.free_at}</span>`;
      }else{
        html += `<br><span class="muted">จองแล้ว</span>`;
      }
    }else{
      html += `<br><span class="muted">ว่าง</span>`;
    }
  }else{
    html += `<b>${it.label || it.object_kind}</b>`;
  }

  tooltipEl.innerHTML = html;
  tooltipEl.style.display = "block";
  tooltipEl.style.left = pageX + 12 + "px";
  tooltipEl.style.top  = pageY + 12 + "px";
}

function hideTooltip(){
  if(!tooltipEl) return;
  tooltipEl.style.display="none";
}

// hover => tooltip
gridEl.addEventListener("mousemove",(e)=>{
  const cell=e.target.closest(".cell");
  if(!cell){ hideTooltip(); return; }
  const x=+cell.dataset.x, y=+cell.dataset.y;
  const it=cellToItem(x,y);
  if(!it){ hideTooltip(); return; }
  showTooltip(it, e.pageX, e.pageY);
});

gridEl.addEventListener("mouseleave", hideTooltip);

// click เลือกโต๊ะ
gridEl.addEventListener("click",(e)=>{
  const cell=e.target.closest(".cell");
  if(!cell) return;
  const x=+cell.dataset.x, y=+cell.dataset.y;
  const it=cellToItem(x,y);
  if(!it) return;

  if(it.type!=="table"){
    toast("อันนี้เป็นสิ่งของในร้าน เลือกจองไม่ได้");
    return;
  }

  if(bookedItemIds.includes(it.item_id)){
    toast("โต๊ะนี้ไม่ว่าง");
    return;
  }

  selectedItemId = it.item_id;
  if(inputItemId) inputItemId.value = it.item_id;
  if(inputLabel)  inputLabel.value  = it.label;

  if(miniInfo){
    miniInfo.innerHTML = `
      <div><b>โต๊ะ:</b> ${it.label}</div>
      <div><b>เริ่ม:</b> ${bookingStart.slice(0,5)}</div>
      <div><b>สิ้นสุด:</b> ${bookingEnd.slice(0,5)}</div>
      <div class="muted">ระยะเวลา ${durationMins} นาที</div>
    `;
  }

  render();
});

/* ---------------- drag-to-pan: ลากเพื่อเลื่อนแปลน ---------------- */

if (scrollEl && gridEl) {
  let isPanning = false;
  let startX = 0, startY = 0;
  let startScrollLeft = 0, startScrollTop = 0;

  scrollEl.addEventListener("mousedown", (e) => {
    if (e.button !== 0) return;               // เฉพาะคลิกซ้าย

    // ถ้าเริ่มลากตรง cell ที่เป็น item (โต๊ะ/ออบเจ็กต์) → ไม่ให้ลาก (ไว้ใช้เลือกโต๊ะ)
    const hitItemCell = e.target.closest(".cell.in-item");
    if (hitItemCell) return;

    isPanning = true;
    scrollEl.classList.add("is-panning");
    startX = e.clientX;
    startY = e.clientY;
    startScrollLeft = scrollEl.scrollLeft;
    startScrollTop  = scrollEl.scrollTop;
    hideTooltip();
    e.preventDefault();
  });

  window.addEventListener("mousemove", (e) => {
    if (!isPanning) return;
    const dx = e.clientX - startX;
    const dy = e.clientY - startY;

    scrollEl.scrollLeft = startScrollLeft - dx;
    scrollEl.scrollTop  = startScrollTop  - dy;
  });

  window.addEventListener("mouseup", () => {
    if (!isPanning) return;
    isPanning = false;
    scrollEl.classList.remove("is-panning");
  });
}

/* ---------------- load published layout ---------------- */

async function loadPublished(){
  try{
    const res = await fetch(`layout_owner_api.php?action=load_published&restaurants_id=${restaurantsId}`);
    const data = await res.json();
    if(!data.layout){
      toast("ร้านนี้ยังไม่มีแปลนที่ publish");
      buildGrid();
      return;
    }

    gridRows = +data.layout.grid_rows;
    gridCols = +data.layout.grid_cols;
    boundary = data.layout.boundary_json || null;

    items = (data.items || []).map(it=>({
      item_id: +it.item_id,
      type: it.type,
      label: it.label,
      capacity: it.capacity ? +it.capacity : null,
      object_kind: it.object_kind,
      cells: it.cells_json
    }));

    buildGrid();
  }catch(err){
    console.error(err);
    toast("โหลดแปลนร้านไม่สำเร็จ");
    buildGrid();
  }
}

loadPublished();
