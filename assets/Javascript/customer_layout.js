// customer_layout.js

let gridRows=20, gridCols=20;
let boundary=null;
let items=[]; 
let busyData = {}; // เก็บข้อมูล { item_id: "14:10" }

const gridEl = document.getElementById("grid");
const overlaysEl = document.getElementById("overlays");
const hintEl = document.getElementById("hint");
const tooltipEl = document.createElement("div"); // สร้าง Tooltip ลอย
tooltipEl.className = "tooltip";
document.body.appendChild(tooltipEl);

// Input Form ทางขวา
const inputTableLabel = document.getElementById("table_label"); // ต้องมี input นี้ในหน้า php
const inputTableId = document.getElementById("item_id"); // hidden input ถ้ามี

// ... (Helper functions: toast, hasCell, etc. เหมือนเดิม) ...
// แต่ขอเพิ่มฟังก์ชัน render ใหม่

function render(){
  // 1. วาด Boundary (เหมือนเดิม)
  const svg = document.getElementById("boundaryLines");
  svg.innerHTML = "";
  if(boundary && boundary.length > 2){
     // ... (โค้ดวาดเส้น boundary เดิม) ...
  }

  // 2. วาด Grid และ Items
  gridEl.innerHTML = "";
  gridEl.appendChild(svg);
  gridEl.appendChild(overlaysEl); // เก็บ overlay ไว้

  // วาด Cells
  for(let r=0; r<gridRows; r++){
    for(let c=0; c<gridCols; c++){
       const cell = document.createElement("div");
       cell.className = "cell";
       cell.dataset.x = c;
       cell.dataset.y = r;
       
       // เช็คว่าช่องนี้เป็นของ Item ไหน
       const it = items.find(i => i.cells.some(p => p[0]===c && p[1]===r));
       
       if(it){
         cell.classList.add(it.type); // table หรือ object
         
         if(it.type === 'table'){
             // ตรวจสอบสถานะว่าง/ไม่ว่าง
             // (สมมติ busyData ใช้ item_id เป็น key)
             if(busyData[it.item_id]){
                 cell.classList.add('unavailable'); // สีแดง
             } else {
                 cell.classList.add('available'); // สีเขียว
             }
         }
       }
       gridEl.appendChild(cell);
    }
  }

  // 3. วาด Labels (ป้ายชื่อ) ทับลงไป
  overlaysEl.innerHTML = ""; 
  items.forEach(it => {
    // หาจุดกึ่งกลางของ Item
    if(it.cells.length === 0) return;
    let minX=999, maxX=-1, minY=999, maxY=-1;
    it.cells.forEach(([x,y]) => {
        if(x<minX) minX=x; if(x>maxX) maxX=x;
        if(y<minY) minY=y; if(y>maxY) maxY=y;
    });
    
    // สร้างป้ายชื่อ
    const labelDiv = document.createElement("div");
    labelDiv.className = "item-label-overlay";
    // คำนวณตำแหน่ง (Grid size = 40px + gap 4px = 44px โดยประมาณ หรือต้องดู CSS)
    // สมมติ CSS Grid gap=4px, cell=40px -> block=44px
    const CELL_SIZE = 44; 
    
    labelDiv.style.left = (minX * CELL_SIZE) + "px";
    labelDiv.style.top = (minY * CELL_SIZE) + "px";
    labelDiv.style.width = ((maxX - minX + 1) * CELL_SIZE - 4) + "px";
    labelDiv.style.height = ((maxY - minY + 1) * CELL_SIZE - 4) + "px";
    
    labelDiv.textContent = it.label; // แสดงชื่อ เช่น "A1", "เวที"
    
    // ถ้าเป็นโต๊ะ ให้ใส่ data ไว้ทำ Hover
    if(it.type === 'table'){
        labelDiv.dataset.itemId = it.item_id;
        labelDiv.dataset.capacity = it.capacity || 4;
        labelDiv.style.cursor = "pointer";
    } else {
        labelDiv.classList.add("obj-label"); // CSS styling สำหรับ object
    }
    
    overlaysEl.appendChild(labelDiv);
  });
}

// --- Event Listeners ---

// 1. Mouse Move บน Grid (ทำ Tooltip)
overlaysEl.addEventListener("mousemove", (e) => {
    const target = e.target;
    if(!target.classList.contains("item-label-overlay") || target.classList.contains("obj-label")) {
        tooltipEl.style.display = "none";
        return;
    }

    const itemId = target.dataset.itemId;
    const capacity = target.dataset.capacity;
    const label = target.textContent;
    
    // เช็คสถานะ
    let statusText = "<span style='color:#22c55e'>ว่าง (Available)</span>";
    let timeText = "";
    
    if(busyData[itemId]){
        // ไม่ว่าง
        statusText = "<span style='color:#ef4444'>ไม่ว่าง (Occupied)</span>";
        // เวลาคืนโต๊ะ (มาจาก API ที่บวก 10 นาทีแล้ว)
        const freeAt = busyData[itemId]; 
        timeText = `<div class='muted'>ว่างเวลา: ${freeAt} น.</div>`;
    }

    tooltipEl.innerHTML = `
        <div style="font-weight:bold">${label}</div>
        <div>ที่นั่ง: ${capacity} คน</div>
        <div>${statusText}</div>
        ${timeText}
    `;
    
    tooltipEl.style.display = "block";
    tooltipEl.style.left = (e.pageX + 15) + "px";
    tooltipEl.style.top = (e.pageY + 15) + "px";
});

overlaysEl.addEventListener("mouseleave", () => {
    tooltipEl.style.display = "none";
});

// 2. Click เลือกโต๊ะ
overlaysEl.addEventListener("click", (e) => {
    const target = e.target;
    if(!target.dataset.itemId) return; // ไม่ใช่โต๊ะ
    
    const itemId = target.dataset.itemId;
    const label = target.textContent;

    if(busyData[itemId]){
        toast("โต๊ะนี้ไม่ว่างในช่วงเวลาที่เลือกครับ");
        return;
    }

    // ผ่าน: เลือกโต๊ะได้
    // กรอกลงฟอร์มขวามือ
    if(inputTableLabel) inputTableLabel.value = label;
    if(inputTableId) inputTableId.value = itemId;

    // Highlight สีโต๊ะที่เลือก (อาจจะทำ class .selected เพิ่ม)
    document.querySelectorAll(".item-label-overlay").forEach(el => el.classList.remove("selected"));
    target.classList.add("selected");
    
    toast(`เลือกโต๊ะ ${label} แล้ว`);
});

// --- API Call ---
async function checkAvailability(){
    const from = document.getElementById("timeFrom").value;
    const to = document.getElementById("timeTo").value;
    if(!from || !to) { toast("กรุณาระบุเวลา"); return; }

    const res = await fetch(`layout_customer_api.php?action=availability&restaurants_id=${restaurantsId}&from=${from}&to=${to}`);
    const data = await res.json();
    
    // data.busy คือ { "item_id": "14:10", ... }
    busyData = data.busy || {};
    render();
    toast("อัปเดตสถานะโต๊ะแล้ว");
}