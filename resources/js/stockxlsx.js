/* Excel and CSV reading and writing, done in the browser (same code as the panel demo). */
const xesc=v=>String(v??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
const colL=n=>{let s='';n++;while(n){const m=(n-1)%26;s=String.fromCharCode(65+m)+s;n=(n-m-1)/26}return s};
const crcT=(()=>{const t=new Uint32Array(256);for(let n=0;n<256;n++){let c=n;for(let k=0;k<8;k++)c=c&1?0xEDB88320^(c>>>1):c>>>1;t[n]=c>>>0}return t})();
const crc=u=>{let c=~0;for(const b of u)c=crcT[(c^b)&255]^(c>>>8);return(~c)>>>0};
function zipStore(files){const enc=new TextEncoder(),parts=[],cen=[];let off=0;
 for(const[name,txt]of files){const nm=enc.encode(name),d=enc.encode(txt),c=crc(d);
  const h=new DataView(new ArrayBuffer(30));h.setUint32(0,0x04034b50,true);h.setUint16(4,20,true);h.setUint16(10,0x5421,true);h.setUint32(14,c,true);h.setUint32(18,d.length,true);h.setUint32(22,d.length,true);h.setUint16(26,nm.length,true);parts.push(new Uint8Array(h.buffer),nm,d);
  const ch=new DataView(new ArrayBuffer(46));ch.setUint32(0,0x02014b50,true);ch.setUint16(4,20,true);ch.setUint16(6,20,true);ch.setUint16(12,0x5421,true);ch.setUint32(16,c,true);ch.setUint32(20,d.length,true);ch.setUint32(24,d.length,true);ch.setUint16(28,nm.length,true);ch.setUint32(42,off,true);cen.push(new Uint8Array(ch.buffer),nm);off+=30+nm.length+d.length}
 const cs=cen.reduce((a,x)=>a+x.length,0),e=new DataView(new ArrayBuffer(22));e.setUint32(0,0x06054b50,true);e.setUint16(8,files.length,true);e.setUint16(10,files.length,true);e.setUint32(12,cs,true);e.setUint32(16,off,true);
 return new Blob([...parts,...cen,new Uint8Array(e.buffer)])}
function xlsx(rows){const W=[28,26,18,20,9,8,9,10,12,10,16,6];
 const sh=rows.map((r,ri)=>`<row r="${ri+1}">${r.map((v,ci)=>{const ref=colL(ci)+(ri+1);if(typeof v==='number'&&ri)return`<c r="${ref}"><v>${v}</v></c>`;return v===''||v==null?'':`<c r="${ref}" t="inlineStr"${ri?'':' s="1"'}><is><t>${xesc(v)}</t></is></c>`}).join('')}</row>`).join('');
 const NS='http://schemas.openxmlformats.org/';
 return zipStore([
  ['[Content_Types].xml',`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="${NS}package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>`],
  ['_rels/.rels',`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="${NS}package/2006/relationships"><Relationship Id="rId1" Type="${NS}officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>`],
  ['xl/workbook.xml',`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="${NS}spreadsheetml/2006/main" xmlns:r="${NS}officeDocument/2006/relationships"><sheets><sheet name="Stock" sheetId="1" r:id="rId1"/></sheets></workbook>`],
  ['xl/_rels/workbook.xml.rels',`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="${NS}package/2006/relationships"><Relationship Id="rId1" Type="${NS}officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="${NS}officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>`],
  ['xl/styles.xml',`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="${NS}spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>`],
  ['xl/worksheets/sheet1.xml',`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="${NS}spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>${W.map((w,i)=>`<col min="${i+1}" max="${i+1}" width="${w}" customWidth="1"/>`).join('')}</cols><sheetData>${sh}</sheetData></worksheet>`]])}
const toCsv=rows=>'\ufeff'+rows.map(r=>r.map(v=>{v=String(v??'');return/[",\n]/.test(v)?'"'+v.replace(/"/g,'""')+'"':v}).join(',')).join('\r\n');
function parseCsv(txt){txt=txt.replace(/^\ufeff/,'');const sep=(txt.split(/\r?\n/)[0].match(/;/g)||[]).length>(txt.split(/\r?\n/)[0].match(/,/g)||[]).length?';':txt.split(/\r?\n/)[0].includes('\t')&&!txt.split(/\r?\n/)[0].includes(',')?'\t':',';
 const rows=[];let row=[],f='',q=false;for(let i=0;i<txt.length;i++){const ch=txt[i];
  if(q){if(ch==='"'){if(txt[i+1]==='"'){f+='"';i++}else q=false}else f+=ch}
  else if(ch==='"')q=true;else if(ch===sep){row.push(f);f=''}else if(ch==='\n'||ch==='\r'){if(ch==='\r'&&txt[i+1]==='\n')i++;row.push(f);rows.push(row);row=[];f=''}else f+=ch}
 if(f||row.length){row.push(f);rows.push(row)}return rows.filter(r=>r.some(c=>String(c).trim()))}
async function unzip(buf){const dv=new DataView(buf),u8=new Uint8Array(buf);let e=buf.byteLength-22;while(e>=0&&dv.getUint32(e,true)!==0x06054b50)e--;if(e<0)throw new Error('zip');
 const n=dv.getUint16(e+10,true);let p=dv.getUint32(e+16,true);const out={};
 for(let k=0;k<n;k++){const m=dv.getUint16(p+10,true),cs=dv.getUint32(p+20,true),fl=dv.getUint16(p+28,true),xl=dv.getUint16(p+30,true),cl=dv.getUint16(p+32,true),lo=dv.getUint32(p+42,true);
  const name=new TextDecoder().decode(u8.subarray(p+46,p+46+fl));p+=46+fl+xl+cl;const st=lo+30+dv.getUint16(lo+26,true)+dv.getUint16(lo+28,true);out[name]={m,data:u8.slice(st,st+cs)}}
 return out}
async function inflate(f){if(!f)return'';let d=f.data;if(f.m===8){const s=new Blob([d]).stream().pipeThrough(new DecompressionStream('deflate-raw'));d=new Uint8Array(await new Response(s).arrayBuffer())}return new TextDecoder().decode(d)}
async function readXlsx(buf){const z=await unzip(buf),X=t=>new DOMParser().parseFromString(t,'application/xml'),tags=(d,n)=>[...d.getElementsByTagNameNS('*',n)];
 const ss=z['xl/sharedStrings.xml']?tags(X(await inflate(z['xl/sharedStrings.xml'])),'si').map(si=>tags(si,'t').map(x=>x.textContent).join('')):[];
 const names=Object.keys(z).filter(k=>/^xl\/worksheets\/sheet\d*\.xml$/.test(k)).sort((a,b)=>(+a.match(/\d+/)||0)-(+b.match(/\d+/)||0));if(!names.length)throw new Error('sheet');
 const doc=X(await inflate(z[names[0]]));const rows=[];
 for(const r of tags(doc,'row')){const row=[];let ci=0;for(const c of tags(r,'c')){const ref=c.getAttribute('r');if(ref){let n=0;for(const ch of ref.replace(/\d+/g,''))n=n*26+ch.charCodeAt(0)-64;ci=n-1}
   const ty=c.getAttribute('t'),v=tags(c,'v')[0]?.textContent??'';row[ci]=ty==='s'?(ss[+v]??''):ty==='inlineStr'?tags(c,'t').map(x=>x.textContent).join(''):v;ci++}
  rows.push([...row].map(x=>x??''))}
 return rows.filter(r=>r.some(c=>String(c).trim()))}
const HK=[['n',/^(medicine|item|product|drug|name|description)/],['g',/(salt|generic|composition|content|molecule)/],['c',/(category|group)/],['p',/^(pack|packing|unit|size)/],['pr',/(purchase|ptr|cost)/],['m',/^(mrp|m\.r\.p|price|rate|sale ?rate)/],['gst',/(gst|tax)/],['lo',/(alert|reorder|min)/],['q',/(stock|qty|quantity|closing|balance)/],['b',/(batch)/],['e',/(exp)/],['mfd',/(mfg ?date|mfd|manufactur(e|ing) date)/],['mf',/(manufactur|company|mfr|marketer|mfg|brand owner)/],['bc',/(barcode|bar code|ean)/],['r',/^(rx|prescription)/],['sch',/(schedule)/],['hsn',/(hsn)/],['df',/(dosage|form)/],['sto',/(storage|store at|temp)/],['rack',/(rack|shelf|location)/],['sup',/(supplier|vendor|distributor|party)/]];
const xnum=v=>{const x=parseFloat(String(v??'').replace(/[₹,\s%]/g,''));return isFinite(x)?x:null};
function xexp(v){v=String(v??'').trim();if(!v)return'';let m;const y=s=>s.length===2?'20'+s:s,p2=s=>String(s).padStart(2,'0');
 if(/^\d{5}(\.\d+)?$/.test(v)){const d=new Date(Date.UTC(1899,11,30)+(+v)*864e5);return d.getUTCFullYear()+'-'+p2(d.getUTCMonth()+1)}
 if(m=v.match(/^(\d{4})[-\/.](\d{1,2})/))return m[1]+'-'+p2(m[2]);
 if(m=v.match(/^(?:\d{1,2}[-\/.])?(\d{1,2})[-\/.](\d{2}|\d{4})$/))return y(m[2])+'-'+p2(m[1]);
 const M='janfebmaraprmayjunjulaugsepoctnovdec';if(m=v.toLowerCase().match(/([a-z]{3})[a-z]*[-\s\/.']*(\d{2}|\d{4})$/)){const i=M.indexOf(m[1]);if(i>=0&&i%3===0)return y(m[2])+'-'+p2(i/3+1)}return''}
function mapRows(rows){let hi=-1,map={};
 for(let r=0;r<Math.min(rows.length,8)&&hi<0;r++){const h=rows[r].map(x=>String(x).trim().toLowerCase());if(h.some(x=>HK[0][1].test(x))){hi=r;h.forEach((x,ci)=>{const k=HK.find(([k,re])=>re.test(x)&&!(k in map));if(k)map[k[0]]=ci})}}
 if(hi<0)return[];const get=(r,k)=>k in map?String(r[map[k]]??'').trim():'';
 return rows.slice(hi+1).map(r=>{const n=get(r,'n');if(!n)return null;const m=xnum(get(r,'m')),q=xnum(get(r,'q')),gst=xnum(get(r,'gst')),lo=xnum(get(r,'lo'));
  return{n,g:get(r,'g'),c:get(r,'c'),p:get(r,'p'),m,q:q==null?null:Math.max(0,Math.round(q)),gst:gst==null?null:(gst<1&&gst>0?Math.round(gst*100):gst),lo:lo==null?null:Math.round(lo),b:get(r,'b').toUpperCase(),e:xexp(get(r,'e')),bc:get(r,'bc').replace(/\.0+$/,'').replace(/\s/g,''),r:/^(y|yes|rx|true|1|h|h1|x)$/i.test(get(r,'r')),...xmore(r,get)}}).filter(Boolean)}
function xmore(r,get){const o={},sc=get(r,'sch').toUpperCase(),st=get(r,'sto').toLowerCase(),pr=xnum(get(r,'pr'));
 if(sc)o.sch=/H1/.test(sc)?'H1':/NDPS|NARC/.test(sc)?'N':/^(SCH(EDULE)?\s*)?X/.test(sc)?'X':/^(SCH(EDULE)?\s*)?H/.test(sc)?'H':/^(SCH(EDULE)?\s*)?G/.test(sc)?'G':'OTC';
 if(st)o.sto=/fridge|refrig|2\s*-?\s*8|cold/.test(st)?'fridge':/cool|25/.test(st)?'cool':'room';
 if(pr!=null)o.pr=pr;for(const k of['mf','df','rack','sup'])if(get(r,k))o[k]=get(r,k);if(get(r,'hsn'))o.hsn=get(r,'hsn').replace(/\D/g,'');if(get(r,'mfd'))o.mfd=xexp(get(r,'mfd'));
 if(o.sch&&RXS.includes(o.sch))o.rxs=1;return o}
const RXS = [];
const COLS = ['Medicine', 'Salt / generic', 'Category', 'Pack', 'MRP', 'GST %', 'Stock', 'Low stock alert', 'Batch', 'Expiry', 'Barcode', 'Rx', 'HSN'];
const SAMPLE = [['Dolo 650', 'Paracetamol 650 mg', 'Fever & pain', 'Strip of 15 tabs', 33.5, 5, 40, 10, 'DO25123', '2028-08', '8901234567890', '', '3004'],
    ['Pan 40', 'Pantoprazole 40 mg', 'Stomach', 'Strip of 15 tabs', 155, 5, 25, 8, 'PA25031', '2027-11', '8902345678901', 'Yes', '3004']];
// the demo's short keys to the server's column names
const NAMES = { n: 'name', g: 'salt', c: 'category', p: 'pack', m: 'mrp', gst: 'gst_rate', q: 'qty', lo: 'low_at', b: 'batch', e: 'expiry', bc: 'barcode', hsn: 'hsn' };

export const toRows = (cells) => mapRows(cells).map((x) => {
    const row = {};
    for (const [from, to] of Object.entries(NAMES)) if (x[from] !== null && x[from] !== undefined && x[from] !== '') row[to] = x[from];
    if (x.r) row.rx = 1;
    return row;
});

export function initStockImport() {
    const file = document.getElementById('imFile');
    if (!file) return;
    const msg = document.getElementById('imMsg');
    const say = (t) => { msg.textContent = t; };
    document.getElementById('imTemplate').addEventListener('click', () => {
        const a = document.createElement('a');
        a.href = URL.createObjectURL(xlsx([COLS, ...SAMPLE]));
        a.download = 'stock-import-template.xlsx';
        a.click();
        setTimeout(() => URL.revokeObjectURL(a.href), 1000);
    });
    document.getElementById('imButton').addEventListener('click', () => file.click());
    file.addEventListener('change', async () => {
        const f = file.files?.[0];
        file.value = '';
        if (!f) return;
        if (f.size > 2 * 1024 * 1024) return say('The file must be under 2 MB.');
        let rows;
        try {
            rows = toRows(/\.csv$/i.test(f.name) ? parseCsv(await f.text()) : await readXlsx(await f.arrayBuffer()));
        } catch {
            return say('This file could not be read. Use .xlsx or .csv.');
        }
        if (!rows.length) return say('No medicines found. The file needs a heading row with a "Medicine" column.');
        if (rows.length > 1000) return say('Import up to 1000 rows at a time.');
        if (!confirm(`Import ${rows.length} rows from ${f.name}? Medicines you already have are updated.`)) return;
        say('Importing...');
        const res = await fetch(file.dataset.url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ rows }),
        }).catch(() => null);
        if (!res?.ok) return say('The import failed. Please try again.');
        location.reload();
    });
}
