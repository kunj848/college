/* N.D. Nakum AI Course Assistant — Floating AI Agent Face Model & Bilingual Guide */
(() => {
'use strict';
const host = document.getElementById('nd-course-assistant');
if (!host || host.shadowRoot) return;
const cfg = JSON.parse(host.dataset.config);
const { adviser, fees } = cfg;

const refs = {
  directory: ['Gujarat Common Admission Services', 'https://gcas.gujgov.edu.in/CMSFORMS/UniversityWiseStats.aspx'],
  duration: ['Indian Nursing Council · Programmes', 'https://indiannursingcouncil.org/nursingprograms'],
  entry: ['Indian Nursing Council · Eligibility', 'https://www.indiannursingcouncil.org/eligibility-criteria'],
  state: ['Gujarat nursing admissions', 'https://www.medadmgujarat.org/ga/Home.aspx'],
  map: ['Google Maps', 'https://www.google.com/maps/search/?api=1&query=N.D.+Nakum+Institute+of+Nursing+Nesda+Road+Sihor+Bhavnagar+364240']
};
const book = {
  bca: {
    name: 'BCA', title: 'Bachelor of Computer Applications',
    about: ['BCA is an undergraduate degree in computing covering software engineering, web technologies, databases and programming labs.',
      'BCA કમ્પ્યુટર એપ્લિકેશન્સની સ્નાતક ડિગ્રી છે જેમાં સોફ્ટવેર એન્જિનિયરિંગ, વેબ ટેક્નોલોજી અને ડેટાબેઝ શીખવવામાં આવે છે.'],
    subjects: ['The college lists Office Automation and C Programming I for semester 1. Other core study areas include web development, databases and Java.',
      'પ્રથમ સેમેસ્ટર માટે Office Automation અને C Programming I દર્શાવેલ છે. અન્ય વિષયોમાં વેબ ડેવલપમેન્ટ, ડેટાબેઝ અને Javaનો સમાવેશ થાય છે.'],
    eligibility: ['Please contact the college admission desk (' + adviser.label + ') to verify Class 12 streams and marks criteria for your batch.',
      'તમારી બેચ માટે ધોરણ 12ની લાયકાત અને ગુણ માટે એડમિશન ડેસ્ક (' + adviser.label + ') પર સંપર્ક કરો.'],
    duration: ['The college site shows semesters 1 to 6. Contact Admissions Desk (' + adviser.label + ') to confirm the current 3-year or 4-year route.',
      'વેબસાઇટ પર સેમેસ્ટર 1 થી 6 દર્શાવેલ છે. 3 કે 4 વર્ષના વિકલ્પ માટે એડમિશન ડેસ્ક (' + adviser.label + ') પર પૂછો.'],
    career: ['Possible paths include software engineering, web development, QA testing and IT support. Ask the college for verified placement guidance.',
      'સોફ્ટવેર એન્જિનિયરિંગ, વેબ ડેવલપમેન્ટ, QA ટેસ્ટિંગ અને IT સપોર્ટ જેવા વિકલ્પો ઉપલબ્ધ છે.']
  },
  bsc: {
    name: 'B.Sc. Nursing', title: 'Bachelor of Science in Nursing',
    about: ['An undergraduate nursing degree combining biomedical sciences with supervised clinical practice and patient-centered care.',
      'નર્સિંગની આ સ્નાતક ડિગ્રીમાં બાયોમેડિકલ વિજ્ઞાન સાથે દેખરેખ હેઠળ ક્લિનિકલ તાલીમ આપવામાં આવે છે.'],
    duration: ['4 years for Basic B.Sc. Nursing.', 'બેઝિક B.Sc. Nursing માટે 4 વર્ષ.'],
    eligibility: ['The general INC route is Class 12 Science with Physics, Chemistry, Biology and English (45% benchmark, age 17 by Dec 31). Confirm current rules with the admission office.',
      'INC મુજબ ધોરણ 12 સાયન્સ (PCB અને અંગ્રેજી, 45% માપદંડ અને 17 વર્ષની ઉંમર) જરૂરી છે.']
  },
  pb: {
    name: 'Post Basic B.Sc. Nursing', title: 'Post Basic B.Sc. Nursing',
    about: ['A 2-year degree upgrade pathway for qualified GNM nurses to strengthen clinical judgment, education and healthcare administration.',
      'લાયકાત ધરાવતા GNM નર્સ માટે ક્લિનિકલ અને વહીવટી કૌશલ્ય વધારતો 2 વર્ષનો ડિગ્રી અભ્યાસક્રમ છે.'],
    duration: ['2 years in regular mode. Confirm study mode with the admission office.', 'નિયમિત અભ્યાસ માટે 2 વર્ષ.'],
    eligibility: ['Class 12 or equivalent, GNM qualification, and valid State Nursing Council registration as RN & RM.',
      'ધોરણ 12 કે સમકક્ષ, GNM પ્રમાણપત્ર અને રાજ્ય નર્સિંગ કાઉન્સિલનું RN & RM રજિસ્ટ્રેશન જરૂરી છે.']
  },
  msc: {
    name: 'M.Sc. Nursing', title: 'Master of Science in Nursing',
    about: ['A postgraduate nursing degree building specialist clinical expertise, nursing pedagogy and clinical research skills.',
      'અનુસ્નાતક નર્સિંગ ડિગ્રી જે વિશેષ ક્લિનિકલ કુશળતા, શિક્ષણ અને સંશોધન પર ધ્યાન કેન્દ્રિત કરે છે.'],
    duration: ['2 years for M.Sc. Nursing.', 'M.Sc. Nursing માટે 2 વર્ષ.'],
    eligibility: ['Recognised B.Sc. / Post Basic B.Sc. Nursing with minimum 55% aggregate, RN/RM registration, and one year of qualifying work experience.',
      'માન્ય B.Sc. / Post Basic B.Sc. Nursingમાં 55% ગુણ, RN/RM નોંધણી અને 1 વર્ષનો અનુભવ જરૂરી છે.']
  },
  gnm: {
    name: 'GNM', title: 'General Nursing and Midwifery',
    about: ['A 3-year diploma covering general nursing foundations, patient care, community health and midwifery training.',
      'સામાન્ય નર્સિંગ, દર્દી સંભાળ, સામુદાયિક આરોગ્ય અને પ્રસૂતિસેવા શીખવતો 3 વર્ષનો ડિપ્લોમા છે.'],
    duration: ['3 years for GNM.', 'GNM માટે 3 વર્ષ.'],
    eligibility: ['Class 12 with English and minimum 40% aggregate marks (Science preferred; ANM/vocational routes per INC norms).',
      'ધોરણ 12માં અંગ્રેજી સાથે ઓછામાં ઓછા 40% ગુણ (INC નિયમો મુજબ ANM/વ્યવસાયલક્ષી માર્ગ પણ માન્ય).']
  },
  anm: {
    name: 'ANM', title: 'Auxiliary Nurse and Midwife',
    about: ['A diploma focused on community healthcare, preventive care, and maternal & child health support.',
      'સામુદાયિક આરોગ્ય, રોગ નિવારણ તથા માતા અને બાળ સંભાળ પર આધારિત ડિપ્લોમા છે.'],
    duration: ['2 years for ANM.', 'ANM માટે 2 વર્ષ.'],
    eligibility: ['Class 12 Arts/Science with English or vocational healthcare route per INC rules. Confirm with the admission desk.',
      'INC નિયમો મુજબ ધોરણ 12 આર્ટ્સ/સાયન્સ અથવા હેલ્થકેર વ્યવસાયલક્ષી પ્રવાહ.']
  }
};
const nursing = ['bsc', 'pb', 'msc', 'gnm', 'anm'];
const labels = {
  bca: ['BCA', 'BCA'], nursing: ['Nursing', 'નર્સિંગ'], contact: ['Contact', 'સંપર્ક'], address: ['Campus location', 'કોલેજનું સરનામું'],
  admission: ['Admissions', 'પ્રવેશ પ્રક્રિયા'], fees: ['Fees', 'ફી'], eligibility: ['Eligibility', 'લાયકાત'], duration: ['Duration', 'સમયગાળો'],
  subjects: ['Subjects', 'વિષયો'], career: ['Career options', 'કારકિર્દી'], directory: ['University', 'યુનિવર્સિટી'],
  all: ['All courses', 'બધા કોર્સ'], compare: ['BCA vs Nursing', 'BCA કે નર્સિંગ'], documents: ['Documents', 'દસ્તાવેજો'],
  open: ['Seats & dates', 'બેઠકો અને તારીખો'], later: ['Semester fees', 'સત્રની ફી'], overview: ['Course overview', 'કોર્સની માહિતી']
};
const guidance = {
  later: ['BCA figures cover only the first term of each class year. Contact Admissions Desk (' + adviser.label + ') for the full payment schedule.', 'BCA માટે ફક્ત પ્રથમ સત્રની ફી આપેલી છે. સંપૂર્ણ ફી માટે ' + adviser.label + ' પર સંપર્ક કરો.'],
  fees: ['Contact Admissions Desk (' + adviser.label + ') for confirmed tuition fee and payment schedule details.', 'ચકાસેલી ફી વિગતો માટે ' + adviser.label + ' પર સંપર્ક કરો.'],
  admission: ['Select your course, review eligibility, and reach our Admissions Desk (' + adviser.label + ') via Call or WhatsApp below.', 'તમારો કોર્સ પસંદ કરી ' + adviser.label + ' પર કૉલ કે WhatsApp કરો.'],
  documents: ['Keep Class 10/12 marksheets, LC, ID proof, passport photos and council/caste certificates ready for verification.', 'ધોરણ 10/12ની માર્કશીટ, LC, ઓળખપત્ર અને પ્રમાણપત્રો ચકાસણી માટે તૈયાર રાખો.'],
  open: ['Confirm current batch seat availability and admission dates directly with Admissions Desk at ' + adviser.label + '.', 'વર્તમાન બેઠકો અને તારીખો માટે ' + adviser.label + ' પર ખાતરી કરો.'],
  local: ['Contact Admissions Desk directly at ' + adviser.label + ' via Call or WhatsApp below.', 'સીધા માર્ગદર્શન માટે નીચે ' + adviser.label + ' પર કૉલ અથવા WhatsApp કરો.']
};

const examples = {
  fees: 'what does it cost|tuition fees|fee structure|how much should i pay|fees ketli chhe|ketla paisa|kitni fees|ફીસ કેટલી છે',
  eligibility: 'eligibility|am i eligible|can i join after 12th|who can apply|marks required|લાયકાત શું છે|ટકા જોઈએ',
  subjects: 'subjects|which subjects|syllabus|curriculum|what will i learn|topics taught|શું ભણાવે છે|સિલેબસ',
  duration: 'duration|how long is the course|how many years|how many semesters|કેટલા વર્ષનો કોર્સ છે',
  contact: 'contact|call|speak to someone|admission helpline|whatsapp|phone number|mobile|સંપર્ક|ફોન નંબર',
  address: 'address|campus location|where is the college|directions|સરનામું|ક્યાં આવેલી છે',
  admission: 'admission|how to apply|application procedure|how to register|એડમિશન|પ્રવેશ કેવી રીતે',
  career: 'career opportunities|jobs after graduation|career scope|job|કારકિર્દી|નોકરી',
  all: 'courses|which courses are available|list of courses|બધા કોર્સ|કયા કોર્સ છે',
  documents: 'document list|documents required|certificates|જરૂરી દસ્તાવેજો',
  open: 'last date|admission deadline|seat availability|is admission open|છેલ્લી તારીખ|બેઠક',
  overview: 'what is|tell me about|full details|માહિતી આપો|શું છે'
};
function features(s) {
  const terms = new Map();
  const add = (k, n = 1) => terms.set(k, (terms.get(k) || 0) + n);
  for (const word of s.split(' ').filter(Boolean)) {
    add('=' + word, 1.6);
    const w = '^' + word + '$';
    for (const n of [2, 3, 4]) for (let j = 0; j <= w.length - n; j++) add(w.slice(j, j + n));
  }
  return terms;
}
function train() {
  const df = new Map(), vectors = [];
  for (const [key, set] of Object.entries(examples)) for (const s of set.split('|')) {
    const terms = features(s.toLowerCase());
    for (const token of terms.keys()) df.set(token, (df.get(token) || 0) + 1);
    vectors.push({ key, terms });
  }
  function norm(terms) {
    let len = 0;
    for (const [token, v] of terms) {
      const w = Math.log1p(v) * (1 + Math.log((1 + vectors.length) / (1 + (df.get(token) || 0))));
      terms.set(token, w);
      len += w * w;
    }
    for (const [token, w] of terms) terms.set(token, w / Math.sqrt(len));
    return terms;
  }
  vectors.forEach(v => norm(v.terms));
  return phrase => {
    const vec = norm(features(phrase));
    const ranked = vectors.map(({ key, terms }) => {
      let sim = 0;
      for (const [k, v] of terms) sim += v * (vec.get(k) || 0);
      return { key, sim };
    }).sort((a, b) => b.sim - a.sim);
    const best = ranked[0], other = ranked.find(t => t.key !== best.key);
    return best.sim >= .45 && best.sim - other.sim >= .05 ? best.key : '';
  };
}
let classify;
const roman = /\b(ketl[iaou]|ketlu|ketlaa|kem|tame|kaya|kai|kya|kevi|joi[eay]|chhe|che|shu|su|aapo|pachi|karvu|levu|mahiti|varsh)\b/i;
function tidy(raw) {
  return raw.normalize('NFKC').toLowerCase().replace(/[૦-૯]/g, d => '૦૧૨૩૪૫૬૭૮૯'.indexOf(d))
    .replace(/[.·]/g, '').replace(/[^a-z0-9\u0a80-\u0aff%₹]+/gu, ' ').trim()
    .replace(/\b(fy|sy|ty)(bca|gnm|anm|pb|bsc|msc)/g, '$1 $2')
    .replace(/બી\s*સી\s*એ|બીસીએ|\bb\s*c\s*a\b|\bbachelor of computer applications?\b/g, ' bca ')
    .replace(/જી\s*એન\s*એમ|\bg\s*n\s*m\b|general nursing(?: and midwifery)?/g, ' gnm ')
    .replace(/એ\s*એન\s*એમ|\ba\s*n\s*m\b|auxiliary nurs\w*/g, ' anm ')
    .replace(/બી\s*એસ\s*સી|બીએસસી|\bb\s*s\s*c\b|bachelor of science(?: in nursing)?/g, ' bsc ')
    .replace(/એમ\s*એસ\s*સી|એમએસસી|\bm\s*s\s*c\b|master of science(?: in nursing)?/g, ' msc ')
    .replace(/પોસ્ટ\s*બેઝિક|પી\s*બી|\b(?:p\s*b|post\s*basic|post)(?:\s*(?:bsc|b sc|sc))?\b/g, ' pb ')
    .replace(/નર્સિ[ંઁ]?ગ|\bnur\w+\b/g, ' nursing ')
    .replace(/\s+/g, ' ').trim();
}
function yearOf(q) {
  q = q.replace(/\b(first|second|third|fourth|1st|2nd|3rd|4th|[1-8]) (semester|sem|term)\b/g, ' ');
  const yearRules = [/\b(?:fy|first|1st|year 1|1 year)\b|પ્રથમ|1 વર્ષ/, /\b(?:sy|second|2nd|year 2|2 year)\b|બીજ|2 વર્ષ/, /\b(?:ty|third|3rd|year 3|3 year)\b|ત્રીજ|3 વર્ષ/, /\b(?:fourth|4th|year 4|4 year)\b|ચોથ|4 વર્ષ/];
  const found = yearRules.map((re, i) => re.test(q) ? i + 1 : 0).filter(Boolean);
  return found.length === 1 ? found[0] : 0;
}
const fresh = () => ({ course: '', pending: '', year: 0, previous: '' });
let state = fresh();
function parse(raw) {
  const q = tidy(raw);
  const ids = [...new Set(q.match(/\b(?:bca|gnm|anm|bsc|msc|pb)\b/g) || [])];
  const broad = /\bnursing\b/.test(q);
  const specific = ids.length === 1 ? ids[0] : '';
  let course = specific || (broad ? 'nursing' : ids.length ? '' : state.course);
  if (!course && !broad && !ids.length && !state.previous && typeof document !== 'undefined') {
    const pageCourses = { bca: 'bca', gnm: 'gnm', 'bsc-nursing': 'bsc', 'pb-bsc-nursing': 'pb', 'msc-nursing': 'msc', nursing: 'nursing' };
    course = pageCourses[document.body.dataset.page] || '';
  }
  const y = yearOf(q);
  let key = '';
  if (/\b(call|phone|helpline|whatsapp|contact|mobile|number|email)\b|સંપર્ક|ફોન|મોબાઇલ|નંબર/.test(q)) key = 'contact';
  else if (/address|location|where is|directions|maps?\b|સરનામ|ક્યાં/.test(q)) key = 'address';
  else if (/hostel|transport|uniform|scholarship|placement|timings?/.test(q)) key = 'local';
  else if (/deadline|seats?|intake|last date|closing date|તારીખ|બેઠક|સીટ/.test(q)) key = 'open';
  else if (/\b(fees?|tuition|cost|amount|₹)\b|ફી/.test(q)) key = 'fees';
  else if (/documents?|certificates?|દસ્તાવેજ/.test(q)) key = 'documents';
  else if (/compare|\bvs\b|difference/.test(q)) key = 'compare';
  else if (/eligib|criteria|qualif|marks|percent|12th|લાયકાત/.test(q)) key = 'eligibility';
  else if (/duration|how many years|how long|વર્ષ/.test(q)) key = 'duration';
  else if (/syll|subject|curriculum|teach|learn|વિષય|સિલેબસ/.test(q)) key = 'subjects';
  else if (/career|scope|jobs?|કારકિર્દી/.test(q)) key = 'career';
  else if (/affiliat|university|mkbu|યુનિવર્સિટી/.test(q)) key = 'directory';
  else if (/admi|apply|inquiry|enquiry|join|પ્રવેશ|એડમિશન/.test(q)) key = 'admission';
  else if (ids.length > 1 || (specific === 'bca' && broad)) key = 'compare';
  else if (/^(hello|hi|hey|namaste|ok|help|thanks|thank you)$/.test(q)) key = 'welcome';
  else {
    classify ||= train();
    const rest = q.replace(/\b(bca|msc|bsc|gnm|anm|nursing|pb|fy|sy|ty|course|program)\b/g, ' ').trim();
    key = rest ? classify(rest) : '';
    if ((!key || key === 'overview' || key === 'all') && (specific || broad)) key = state.pending || 'overview';
    if (!key) key = 'fallback';
  }
  if (key === 'compare') return { key, ids: ids.length > 1 ? ids : ['bca', 'nursing'], course: '' };
  return { key, course: key === 'all' ? '' : course, year: y || (state.pending === 'fees' ? state.year : 0) };
}

let language = 'en';
const t = (en, gu) => language === 'gu' ? gu : en;
const tr = pair => t(...pair);
const nameOf = c => book[c]?.name || tr(labels[c] || ['', '']);
const titles = { bca: ['Computer applications', 'કમ્પ્યુટર એપ્લિકેશન્સ'], gnm: ['Diploma · 3 years', 'ડિપ્લોમા · 3 વર્ષ'], anm: ['Diploma · 2 years', 'ડિપ્લોમા · 2 વર્ષ'], bsc: ['Degree · 4 years', 'ડિગ્રી · 4 વર્ષ'], pb: ['Regular degree · 2 years', 'નિયમિત ડિગ્રી · 2 વર્ષ'], msc: ['Postgraduate · 2 years', 'અનુસ્નાતક · 2 વર્ષ'], nursing: ['Patient and community care', 'દર્દી અને સમુદાયની સંભાળ'] };
const courseQuery = (course, key = 'overview', year = 0) => ({ key, course, year });
const quick = (keys, course = '') => keys.map(k => courseQuery(course, k));
const courseOptions = (key = 'overview', onlyNursing = false, year = 0) => (onlyNursing ? nursing : ['bca', ...nursing]).map(c => courseQuery(c, key, year));

function answer(req) {
  const { course: c, key: k, year, ids } = req, course = book[c];
  const out = { title: '', body: '', list: [], links: [], actions: [], fees: [], note: '' };
  const page = (anchor = '', caption = t('Course page', 'કોર્સનું પાનું')) => {
    if (cfg.pages[c]) out.links.push([caption, cfg.root + cfg.pages[c] + anchor]);
  };
  const ref = id => out.links.push(refs[id]);
  const needs = ['duration', 'subjects', 'career', 'eligibility', 'fees', 'overview'].includes(k) && !course && !ids;
  if (k === 'welcome' || k === 'all' || needs) {
    const only = c === 'nursing' && k !== 'all' && k !== 'welcome';
    const next = needs ? k : 'overview';
    out.title = only ? t('Nursing programmes', 'નર્સિંગ અભ્યાસક્રમો') : t('Explore courses', 'કોર્સ પસંદ કરો');
    out.body = next === 'overview' ? t('Select a course to explore syllabus, eligibility & fees.', 'વિગતો જોવા માટે કોર્સ પસંદ કરો.') : t('Select a course for ', 'કોર્સ પસંદ કરો · ') + tr(labels[next]);
    out.actions = courseOptions(next, only, year);
    out.picker = true;
    out.pending = next;
  } else if (k === 'fees') {
    out.title = t('Course fees', 'કોર્સની ફી');
    for (const id of [c]) {
      const record = fees[id], first = record?.period === 'first_term';
      const rows = (record?.amounts || []).map((amount, i) => ({
        year: i + 1,
        label: [t('FY · First year', 'FY · પ્રથમ વર્ષ'), t('SY · Second year', 'SY · બીજું વર્ષ'), t('TY · Third year', 'TY · ત્રીજું વર્ષ'), t('4th year', 'ચોથું વર્ષ')][i],
        value: '₹' + Number(amount).toLocaleString('en-IN')
      })).filter(row => !year || row.year === year);
      out.fees.push({
        name: nameOf(id), rows, first,
        label: rows.length ? (first ? t('First term only', 'ફક્ત પ્રથમ સત્રની ફી') : t('By class year', 'વર્ષ પ્રમાણે ફી')) :
          t('Contact Admissions Desk (' + adviser.label + ') for confirmed fees.', 'ફીની વિગત માટે ' + adviser.label + ' પર પૂછો.')
      });
    }
    out.note = t('Confirm final fee schedule with Admissions Desk before paying.', 'ચુકવણી પહેલાં એડમિશન ડેસ્ક પર ખાતરી કરો.');
    out.actions = quick(['duration', 'eligibility', 'admission', 'all'], c);
  } else if (k === 'compare') {
    out.title = t('Compare courses', 'કોર્સની સરખામણી');
    out.list = ids.map(id => [nameOf(id), tr(titles[id]) + ' · ' + (book[id]?.title || '')]);
    out.actions = ids.map(id => courseQuery(id));
  } else if (k === 'contact') {
    out.title = adviser.name;
    out.body = t('Call ', 'ફોન કરો ') + adviser.label + t(' or message on WhatsApp below.', ' અથવા નીચે WhatsApp પસંદ કરો.');
    out.actions = quick(['address', 'admission', 'all'], c);
  } else if (k === 'address') {
    out.title = t('N. D. Nakum College', 'એન. ડી. નકુમ કોલેજ');
    out.body = t('Nesda Road, Opp. Rupali Society, Sihor, Bhavnagar, Gujarat 364240.', 'નેસડા રોડ, રૂપાલી સોસાયટી સામે, સિહોર, ભાવનગર, ગુજરાત 364240.');
    ref('map');
    out.actions = quick(['contact', 'all'], c);
  } else if (k === 'directory') {
    out.title = tr(labels.directory);
    out.body = t('Check programme-specific university affiliation & approval with the admission desk (' + adviser.label + ').', 'યુનિવર્સિટી મંજૂરી અંગે એડમિશન ડેસ્ક (' + adviser.label + ') પર ખાતરી કરો.');
    ref('directory');
    out.actions = quick(['contact', 'all'], c);
  } else if (Object.hasOwn(guidance, k)) {
    out.title = [nameOf(c), k === 'local' ? t('Confirm with the college', 'કોલેજમાં ખાતરી કરો') : tr(labels[k])].filter(Boolean).join(' · ');
    out.body = tr(guidance[k]);
    if (k === 'admission') out.links.push([t('Open inquiry form', 'ઇન્ક્વાયરી ફોર્મ ખોલો'), cfg.root + 'index.php#admissions-inquiry']);
    if ((k === 'open' || k === 'admission') && ['gnm', 'bsc', 'anm'].includes(c)) ref('state');
    out.actions = quick(k === 'admission' ? ['eligibility', 'fees', 'documents'] : ['contact', 'all'], c);
  } else if (course && ['overview', 'subjects', 'eligibility', 'duration', 'career'].includes(k)) {
    out.title = k === 'overview' ? course.title : nameOf(c) + ' · ' + tr(labels[k]);
    out.body = tr(course[k] || course.about);
    if (k === 'overview' && c !== 'bca') out.list.push([tr(labels.duration), tr(course.duration)]);
    if (c !== 'bca' && k === 'eligibility') ref('entry');
    if (c !== 'bca' && (k === 'duration' || k === 'overview')) ref('duration');
    const anchors = c === 'bca' ? { subjects: '#curriculum', eligibility: '#bca-admission', career: '#careers' } : { subjects: '#course-curriculum', career: '#course-careers', eligibility: '#course-eligibility' };
    page(anchors[k] || '', k === 'subjects' ? t('View syllabus', 'અભ્યાસક્રમ જુઓ') : undefined);
    out.actions = quick(['fees', 'eligibility', 'subjects', 'duration', 'career', 'admission', 'all'].filter(i => i !== k), c);
  } else {
    out.title = t('What would you like to know?', 'તમારે શું જાણવું છે?');
    out.body = t('Ask me about BCA or Nursing courses, fees & eligibility — or reach Admissions Desk at ' + adviser.label + '.', 'BCA અથવા નર્સિંગ કોર્સ, ફી અને લાયકાત વિશે પૂછો અથવા ' + adviser.label + ' પર સંપર્ક કરો.');
    out.actions = quick(['all', 'fees', 'contact'], c);
  }
  return out;
}

const css = `:host{all:initial;position:fixed;bottom:max(20px,env(safe-area-inset-bottom));right:max(22px,env(safe-area-inset-right));z-index:140;color:#122640;font:14px/1.52 Inter,"Noto Sans Gujarati","Segoe UI",Arial,sans-serif;letter-spacing:normal;text-align:left;direction:ltr;--ink:#102544;--gold:#e4bf70;--muted:#506078;--line:#dbe3ec;color-scheme:light}
*{box-sizing:border-box}
[hidden]{display:none!important}
button,a,input{font:inherit;letter-spacing:inherit}
button,a{-webkit-tap-highlight-color:transparent;touch-action:manipulation;cursor:pointer;color:inherit;text-decoration:none;transition:background .22s ease,box-shadow .22s ease,transform .22s ease,border-color .22s ease}
button{background:none;border:0;padding:0;text-align:left}
button:focus-visible,a:focus-visible{outline:3px solid #38bdf8;outline-offset:2px}
svg{display:block;flex-shrink:0}
button:active,a:active{transform:scale(.98)}

/* Sleek AI Agent Face Launcher */
.launch{position:relative;height:62px;display:flex;align-items:center;gap:12px;border:1px solid rgba(228,191,112,.72);border-radius:36px;background:linear-gradient(135deg,#0C1A34 0%,#16325C 62%,#1D447B 100%);box-shadow:0 14px 34px rgba(6,14,29,.42),0 0 0 1px rgba(255,255,255,.12) inset,0 6px 20px rgba(216,181,106,.18);color:#FFFFFF;padding:6px 20px 6px 7px}
.launch:hover{transform:translateY(-3px) scale(1.015);border-color:#F3D892;box-shadow:0 18px 40px rgba(6,14,29,.52),0 0 24px rgba(56,189,248,.22)}
.ai-orb{position:relative;width:48px;height:48px;border-radius:50%;display:grid;place-items:center;background:radial-gradient(circle at 32% 24%,#295591 0%,#0E203E 62%,#071122 100%);border:1.5px solid rgba(228,191,112,.85);box-shadow:0 4px 14px rgba(0,0,0,.4),0 0 16px rgba(94,234,212,.25);flex-shrink:0}
.ai-orb::before{content:'';position:absolute;inset:-4px;border-radius:50%;border:1px dashed rgba(228,191,112,.45);animation:aiOrbit 14s linear infinite;pointer-events:none}
.ai-orb svg{width:34px;height:34px}
.ai-online{position:absolute;right:-1px;bottom:-1px;width:11px;height:11px;border-radius:50%;background:#22C55E;border:2px solid #0E203E;box-shadow:0 0 8px rgba(34,197,94,.7)}
.ai-eye{transform-box:fill-box;transform-origin:center;animation:aiBlink 4.6s ease-in-out infinite}
@keyframes aiOrbit{to{transform:rotate(360deg)}}
@keyframes aiBlink{0%,92%,100%{transform:scaleY(1)}95%,97%{transform:scaleY(.14)}}
.launch-copy{display:flex;flex-direction:column;line-height:1.15}
.launch-copy strong{font-family:Manrope,Inter,sans-serif;font-size:15px;font-weight:800;color:#FFFFFF;letter-spacing:.01em}
.launch-copy small{font-size:11px;font-weight:600;color:#EAD196;letter-spacing:.06em;text-transform:uppercase;margin-top:2px}

/* Dialog Panel */
.panel{display:flex;flex-direction:column;width:min(410px,calc(100vw - 32px));height:min(660px,calc(100vh - 48px));height:min(660px,calc(100dvh - 48px));overflow:hidden;border:1px solid #cfba898f;background:#f5f7fb;border-radius:23px;box-shadow:0 24px 80px -16px #05133066,0 5px 20px #05133026;animation:enter .24s cubic-bezier(.18,.85,.36,1);transform-origin:bottom right}
@keyframes enter{from{opacity:0;transform:translateY(10px) scale(.977)}}
.top,.brand,.tools,.contact,.actions,.entry,.chip,.row,.fee-head,.choice,.call,.wa{display:flex;align-items:center}
.top{padding:15px 14px 15px 16px;gap:6px;background:radial-gradient(ellipse at 100% 10%,#1d416e,transparent 72%),#0e213e;color:white;border-bottom:2px solid #e4bf70}
.brand{flex:1;gap:11px;line-height:1.2}
.brand .ai-orb{width:42px;height:42px}
.brand .ai-orb svg{width:30px;height:30px}
.brand strong{font-family:Georgia,'Times New Roman',serif;font-size:19px;white-space:nowrap}
.brand small{display:block;color:#eed495;font-size:11px;letter-spacing:.75px;margin-top:4px}
.tools{gap:2px}
.tools button{min-height:36px;min-width:34px;border-radius:10px;display:grid;place-items:center}
.tools button:hover{background:#ffffff25}
.tools .lang{padding:0 8px;font-size:12px;border:1px solid #ffffff52;min-height:31px;font-weight:600;margin-right:4px}
.tools svg{width:18px;height:18px}
.log{overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#a6b7c8 transparent;min-height:0;flex:1;padding:20px 18px 16px;overflow-wrap:anywhere}
.welcome{padding:4px 1px 0}
.eyebrow{display:flex;align-items:center;gap:7px;color:#78581c;letter-spacing:1.45px;text-transform:uppercase;font-size:10px;font-weight:700}
.eyebrow svg{width:17px;height:17px}
h2,h3,p{margin:0}
h2{font:700 26px/1.18 Georgia,"Noto Serif Gujarati",serif;letter-spacing:-.4px;margin:9px 0}
.welcome p{color:var(--muted);font-size:14px;line-height:1.55;margin-bottom:18px}
.choice{width:100%;gap:13px;border:1px solid var(--line);background:white;border-radius:15px;padding:13px 14px;margin:10px 0;box-shadow:0 3px 6px #183f7206}
.choice>span:nth-child(2){flex:1}
.choice strong{display:block;font-size:16px}
.choice small{color:var(--muted);display:block;font-size:12px;margin-top:2px}
.choice>svg{color:#375579;width:17px}
.tile{height:44px;width:44px;background:#e9f2ff;color:#175d9a;display:grid;place-items:center;border-radius:12px}
.tile svg{width:24px;height:24px}
.green{background:#e3f5ee;color:#0e786b}
.actions{gap:7px;flex-wrap:wrap;margin-top:12px}
.chip{border:1px solid #cdd9e6;color:#1a4269;gap:6px;font-size:12px;font-weight:600;line-height:1.35;border-radius:20px;background:white;padding:9px 12px;min-height:36px}
.chip svg{width:16px;height:16px}
.choice:hover,.chip:hover{border-color:#b2934f;background:#fffaf0;box-shadow:0 3px 10px #0e294110;transform:translateY(-1px)}
.example{display:flex;align-items:center;gap:8px;justify-content:space-between;color:#28486c;background:transparent;font-size:13px;font-weight:500;width:100%;padding:15px 3px;margin-top:17px;border-top:1px solid #dbe3ec}
.example:hover{text-decoration:underline}
.example svg{width:16px;height:16px}
.mine{margin:19px 0 10px auto;width:fit-content;max-width:90%;padding:10px 15px;color:white;background:#193d67;border-radius:16px 16px 4px 16px;white-space:pre-wrap}
.reply{padding:15px 16px;border:1px solid #dce4ec;border-radius:4px 16px 16px 16px;background:white;color:#253c58;box-shadow:0 3px 8px #153b6005}
.reply h3{font-size:15px;line-height:1.42;color:var(--ink)}
.reply p{margin-top:7px}
.note{color:#55647a;font-size:12px;margin-top:10px}
.ref{display:flex;align-items:center;gap:5px;width:fit-content;color:#185a91;font-size:12px;font-weight:600;margin-top:9px;text-decoration:underline;text-underline-offset:3px}
.ref svg{width:14px;height:14px}
.picker{display:grid;gap:6px;margin-top:12px}
.picker .chip{justify-content:space-between;border-radius:10px;width:100%;font-size:13px;min-height:39px;padding:9px 12px}
.fee{margin-top:10px;border:1px solid var(--line);border-radius:11px;overflow:hidden}
.fee-head{background:#edf4fb;padding:9px 11px;align-items:flex-start;flex-direction:column;font-size:13px}
.fee-head small{font-size:12px;color:#465e76}
.fee.first .fee-head{background:#fcf3de}
.row{padding:9px 11px;justify-content:space-between;font-size:13px;font-variant-numeric:tabular-nums}
.row+.row{border-top:1px solid #edf0f4}
.row strong{color:#102b50;font-size:15px}
.list{margin-top:10px;padding-top:9px;border-top:1px solid #e3e9ef;font-size:13px}
.list strong{display:block;margin-bottom:3px}
.bottom{border-top:1px solid #dbe3ec;background:white;padding:12px 15px 15px}
.contact{justify-content:space-between;gap:7px;margin:0 1px 12px}
.person{line-height:1.45;flex:1}
.person b{display:block;font-size:13px}
.person a{display:block;font-size:12px;white-space:nowrap;letter-spacing:.15px;color:#38536f}
.person a:hover{text-decoration:underline}
.call,.wa{justify-content:center;border-radius:11px;gap:6px;font-weight:600;font-size:12px;padding:10px 11px;line-height:1.4;min-height:40px}
.call svg,.wa svg{height:17px;width:17px}
.call{background:#e9eff7;color:#173b64}
.call:hover{background:#d4e4f7}
.wa{background:#e0f6ea;color:#09643c}
.wa:hover{background:#c9efd8}
.entry{gap:7px;padding:5px 5px 5px 14px;border:1px solid #c8d5e1;border-radius:15px;background:#f8fafc}
.entry:focus-within{border-color:#365c86;box-shadow:0 0 0 3px #24456812}
input{background:none;min-width:0;flex:1;color:#102544;font-size:14px;border:0;padding:5px 0;outline:0}
input::placeholder{color:#5e7087}
.send{height:39px;width:39px;display:grid;place-items:center;background:var(--ink);border-radius:11px;color:#ffe199}
.send:hover{background:#214875}
.send svg{width:19px;height:19px}
@media(max-width:520px){
  :host{right:12px;bottom:max(12px,env(safe-area-inset-bottom))}
  :host([open]){right:0;left:0;top:var(--guide-top,0px);bottom:auto;z-index:240}
  .panel{width:100%;height:100vh;height:var(--guide-height,100dvh);max-height:none;border:0;border-radius:0}
  .top{padding:calc(12px + env(safe-area-inset-top)) 12px 12px}
  .bottom{padding:12px 12px max(12px,env(safe-area-inset-bottom))}
  input{font-size:16px}
  .launch{height:54px;padding:5px 15px 5px 6px}
  .ai-orb{height:42px;width:42px}
  .ai-orb svg{width:30px;height:30px}
}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
@media print{:host{display:none}}
`;

const paths = {
  spark: 'm10 3 2.5 6.5L19 12l-6.5 2.5L10 21l-2.5-6.5L1 12l6.5-2.5L10 3Zm9-2v6m-3-3h6',
  reset: 'M3 11a9 9 0 1 1 2.3 7M3 4v7h7',
  close: 'M6 6l12 12M18 6 6 18', arrow: 'M5 12h14M13 6l6 6-6 6', ext: 'M6 18 18 6M6 6h12v12',
  bca: 'M3 17V5Q3 4 4 4H20Q21 4 21 5V17M1 18h22l-1 2H2l-1-2ZM10 8l-3 3 3 3m4-6 3 3-3 3',
  nursing: 'M5 3H3v6a5 5 0 0 0 10 0V3h-2M5 2v2m6-2v2M8 14v2a5.5 5.5 0 0 0 11 0v-4M16 9a3 3 0 1 0 6 0 3 3 0 1 0-6 0',
  fees: 'M6 4h12M6 9h12M8 4a5 5 0 0 1 0 10H6l9 7', address: 'M12 22S4 15 4 10a8 8 0 1 1 16 0c0 5-8 12-8 12Zm-3-12a3 3 0 1 0 6 0 3 3 0 1 0-6 0',
  admission: 'M2 9 12 4l10 5-10 5L2 9ZM6 11v6q6 4 12 0v-6m4-2v7',
  phone: 'M6 3h2l2 5-2.5 2.5a14 14 0 0 0 6 6L16 14l5 2v3a2 2 0 0 1-2 2A18 18 0 0 1 3 5a2 2 0 0 1 2-2Z',
  wa: 'M21 12a9 9 0 0 1-13 8l-5 1 1-5A9 9 0 1 1 21 12ZM9 8l1 2-1 1q1 3 4 4l1-1 2 1q0 2-2 2-6-1-7-7 0-2 2-2Z',
  send: 'M21 3 3 10l7 4 4 7 7-18ZM10 14 21 3'
};

const dom = host.attachShadow({ mode: 'open' });
const node = (tag, cl, text) => {
  const e = document.createElement(tag);
  if (cl) e.className = cl;
  if (text != null) e.textContent = text;
  return e;
};
function icon(key) {
  const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
  for (const [k, v] of Object.entries({ viewBox: '0 0 24 24', stroke: 'currentColor', 'stroke-width': '1.8', fill: 'none', 'stroke-linejoin': 'round', 'stroke-linecap': 'round', 'aria-hidden': 'true' })) svg.setAttribute(k, v);
  const path = document.createElementNS(svg.namespaceURI, 'path');
  path.setAttribute('d', paths[key]);
  svg.append(path);
  return svg;
}

/**
 * 3D-Styled Holographic AI Agent Face Model SVG
 */
function buildAIAgentFace(uid) {
  const ns = 'http://www.w3.org/2000/svg';
  const el = (tag, attrs) => {
    const n = document.createElementNS(ns, tag);
    for (const [k, v] of Object.entries(attrs || {})) n.setAttribute(k, v);
    return n;
  };
  const svg = el('svg', { viewBox: '0 0 64 64', fill: 'none', 'aria-hidden': 'true' });
  const defs = el('defs');

  const gHead = el('linearGradient', { id: 'aiHead_' + uid, x1: '18', y1: '10', x2: '48', y2: '54', gradientUnits: 'userSpaceOnUse' });
  gHead.append(
    el('stop', { offset: '0%', 'stop-color': '#FFFFFF' }),
    el('stop', { offset: '55%', 'stop-color': '#DCE7F7' }),
    el('stop', { offset: '100%', 'stop-color': '#8EAAD2' })
  );
  const gVisor = el('linearGradient', { id: 'aiVisor_' + uid, x1: '18', y1: '24', x2: '46', y2: '40', gradientUnits: 'userSpaceOnUse' });
  gVisor.append(
    el('stop', { offset: '0%', 'stop-color': '#09152B' }),
    el('stop', { offset: '100%', 'stop-color': '#132D56' })
  );
  const gGold = el('linearGradient', { id: 'aiGold_' + uid, x1: '10', y1: '10', x2: '54', y2: '54', gradientUnits: 'userSpaceOnUse' });
  gGold.append(
    el('stop', { offset: '0%', 'stop-color': '#F6DFA4' }),
    el('stop', { offset: '100%', 'stop-color': '#C69742' })
  );
  defs.append(gHead, gVisor, gGold);

  // Subtle neck / shoulders silhouette
  const shoulders = el('path', { d: 'M16 58 C18 49, 25 47, 32 47 C39 47, 46 49, 48 58 Z', fill: 'url(#aiHead_' + uid + ')', opacity: '0.92' });
  // Headset ear pods
  const earL = el('rect', { x: '11', y: '25', width: '5', height: '14', rx: '2.5', fill: 'url(#aiGold_' + uid + ')' });
  const earR = el('rect', { x: '48', y: '25', width: '5', height: '14', rx: '2.5', fill: 'url(#aiGold_' + uid + ')' });
  // Crown neural node
  const antenna = el('line', { x1: '32', y1: '12', x2: '32', y2: '6', stroke: 'url(#aiGold_' + uid + ')', 'stroke-width': '2', 'stroke-linecap': 'round' });
  const nodeOrb = el('circle', { cx: '32', cy: '5', r: '2.5', fill: '#5EEAD4' });
  // Sculpted 3D head capsule
  const head = el('rect', { x: '15', y: '12', width: '34', height: '36', rx: '16', fill: 'url(#aiHead_' + uid + ')', stroke: 'rgba(255,255,255,0.7)', 'stroke-width': '1' });
  // Specular highlight across forehead
  const gloss = el('path', { d: 'M22 17 C27 14, 37 14, 42 17', stroke: '#FFFFFF', 'stroke-width': '2', 'stroke-linecap': 'round', opacity: '0.85' });
  // Dark glass visor faceplate
  const visor = el('rect', { x: '18.5', y: '22.5', width: '27', height: '16', rx: '8', fill: 'url(#aiVisor_' + uid + ')', stroke: 'rgba(228,191,112,0.55)', 'stroke-width': '1' });
  // Expressive glowing AI eyes
  const eyeL = el('ellipse', { class: 'ai-eye', cx: '26.5', cy: '29.5', rx: '2.6', ry: '3.1', fill: '#5EEAD4' });
  const eyeR = el('ellipse', { class: 'ai-eye', cx: '37.5', cy: '29.5', rx: '2.6', ry: '3.1', fill: '#5EEAD4' });
  const glintL = el('circle', { cx: '27.2', cy: '28.2', r: '0.9', fill: '#FFFFFF' });
  const glintR = el('circle', { cx: '38.2', cy: '28.2', r: '0.9', fill: '#FFFFFF' });
  // Warm AI counselor smile curve
  const smile = el('path', { d: 'M27 35 Q32 38.2 37 35', stroke: '#EAD196', 'stroke-width': '1.8', 'stroke-linecap': 'round', fill: 'none' });

  svg.append(defs, shoulders, earL, earR, antenna, nodeOrb, head, gloss, visor, eyeL, eyeR, glintL, glintR, smile);
  return svg;
}

function makeAiOrb(uid) {
  const orb = node('span', 'ai-orb');
  orb.append(buildAIAgentFace(uid), node('span', 'ai-online'));
  return orb;
}

function link(text, href, cl) {
  const a = node('a', cl, text);
  a.href = href;
  if (!href.startsWith('tel:')) { a.target = '_blank'; a.rel = 'noopener noreferrer'; }
  a.dataset.noBarba = '';
  return a;
}
function btn(cl, fn, ico) {
  const b = node('button', cl);
  b.type = 'button';
  b.addEventListener('click', fn);
  if (ico) b.append(icon(ico));
  return b;
}
function accessible(b, label) {
  b.setAttribute('aria-label', label);
  b.title = label;
}

const launch = btn('launch', () => toggle(true));
const launchOrb = makeAiOrb('launch');
const launchCopy = node('span', 'launch-copy');
const launchTitle = node('strong', '', 'Ask Nakum');
const launchSub = node('small', '', 'AI Admissions Guide');
launchCopy.append(launchTitle, launchSub);
launch.append(launchOrb, launchCopy);
launch.setAttribute('aria-controls', 'nakum-panel');
launch.setAttribute('aria-haspopup', 'dialog');
launch.setAttribute('aria-expanded', 'false');

const panel = node('section', 'panel');
panel.id = 'nakum-panel';
panel.hidden = true;
panel.setAttribute('role', 'dialog');
panel.setAttribute('aria-labelledby', 'nakum-title');

const topbar = node('div', 'top'), brand = node('div', 'brand'), title = node('div'), sub = node('small'), tools = node('div', 'tools');
title.id = 'nakum-title';
title.append(node('strong', '', 'Nakum AI Guide'), sub);
brand.append(makeAiOrb('hdr'), title);

let timeline = [];
const lang = btn('lang', () => { language = t('gu', 'en'); refresh(); });
const reset = btn('', () => { timeline = []; state = fresh(); input.value = ''; refresh(); if (!mobile()) input.focus(); }, 'reset');
const closeBtn = btn('', () => toggle(false), 'close');
tools.append(lang, reset, closeBtn);
topbar.append(brand, tools);

const log = node('div', 'log');
log.setAttribute('role', 'log');
log.setAttribute('aria-live', 'polite');
log.setAttribute('aria-relevant', 'additions');
log.tabIndex = 0;

const foot = node('div', 'bottom'), contact = node('div', 'contact'), person = node('div', 'person');
const tel = 'tel:+' + adviser.number;
person.append(node('b', '', adviser.name), link(adviser.label, tel));
const call = link('', tel, 'call'), wa = link('WhatsApp', 'https://wa.me/' + adviser.number, 'wa');
wa.prepend(icon('wa'));
contact.append(person, call, wa);

const entry = node('form', 'entry'), input = node('input'), send = btn('send', () => {}, 'send');
send.type = 'submit';
input.maxLength = 350;
input.setAttribute('autocomplete', 'off');
input.setAttribute('enterkeyhint', 'send');
entry.append(input, send);
foot.append(contact, entry);
panel.append(topbar, log, foot);
dom.append(node('style', '', css), launch, panel);

const mobile = () => window.matchMedia('(max-width:520px)').matches;
function sizing() {
  if (!panel.hidden && window.visualViewport) {
    host.style.setProperty('--guide-height', window.visualViewport.height + 'px');
    host.style.setProperty('--guide-top', window.visualViewport.offsetTop + 'px');
  }
}
function toggle(open) {
  host.toggleAttribute('open', open);
  panel.hidden = !open;
  launch.hidden = open;
  launch.setAttribute('aria-expanded', String(open));
  if (open) { sizing(); (mobile() ? closeBtn : input).focus({ preventScroll: true }); reveal(); }
  else launch.focus({ preventScroll: true });
}
function updateDesk() {
  const c = nameOf(state.course);
  const message = t('Hello, I would like admission guidance for ' + (c || 'N. D. Nakum College') + '.', 'નમસ્તે, મને ' + (c || 'N. D. Nakum College') + ' માટે પ્રવેશ અંગે માહિતી આપશો.');
  wa.href = 'https://wa.me/' + adviser.number + '?text=' + encodeURIComponent(message);
}
function question(req) {
  const k = req.key, c = nameOf(req.course);
  if (k === 'overview') return c;
  if (k === 'all') return nameOf('all');
  if (k === 'compare') return req.ids.map(nameOf).join(t(' vs ', ' અને '));
  return (c ? c + ' · ' : '') + nameOf(k);
}
function welcome() {
  const box = node('div', 'welcome'), kicker = node('div', 'eyebrow', t('AI Student Counselor', 'AI વિદ્યાર્થી સહાય કેન્દ્ર'));
  kicker.prepend(icon('spark'));
  box.append(kicker, node('h2', '', t('How can I help you?', 'હું તમને કેવી રીતે મદદ કરું?')),
    node('p', '', t('Choose a department or ask about courses, fees and eligibility.', 'વિભાગ પસંદ કરો અથવા કોર્સ, ફી અને લાયકાત વિશે પૂછો.')));
  for (const [c, desc] of [['bca', t('Bachelor of Computer Applications', 'બેચલર ઑફ કમ્પ્યુટર એપ્લિકેશન્સ')], ['nursing', t('GNM, ANM, B.Sc., Post Basic & M.Sc.', 'GNM, ANM, B.Sc., પોસ્ટ બેઝિક અને M.Sc.')]]) {
    const choice = btn('choice', () => ask(courseQuery(c))), tile = node('span', 'tile' + (c === 'nursing' ? ' green' : '')), details = node('span');
    tile.append(icon(c));
    details.append(node('strong', '', nameOf(c)), node('small', '', desc));
    choice.append(tile, details, icon('arrow'));
    box.append(choice);
  }
  const shortcuts = node('div', 'actions');
  for (const k of ['fees', 'admission', 'address']) {
    const b = btn('chip', () => ask(courseQuery('', k)), k);
    b.append(k === 'address' ? t('Location', 'સરનામું') : nameOf(k));
    shortcuts.append(b);
  }
  const example = btn('example', () => ask({ key: 'compare', course: '', ids: ['gnm', 'bsc'] }));
  example.append(t('How do GNM and B.Sc. Nursing differ?', 'GNM અને B.Sc. Nursing વચ્ચે શું તફાવત છે?'), icon('arrow'));
  box.append(shortcuts, example);
  log.append(box);
}
function render(req, raw) {
  const text = answer(req), turn = node('div', 'turn');
  turn.append(node('div', 'mine', raw || question(req)));
  const card = node('article', 'reply');
  card.append(node('h3', '', text.title));
  if (text.body) card.append(node('p', '', text.body));
  for (const [label, value] of text.list) {
    const row = node('div', 'list');
    row.append(node('strong', '', label), value);
    card.append(row);
  }
  for (const f of text.fees) {
    const table = node('div', 'fee' + (f.first ? ' first' : '')), header = node('div', 'fee-head');
    header.append(node('b', '', f.name), node('small', '', f.label));
    table.append(header);
    for (const r of f.rows) {
      const row = node('div', 'row');
      row.append(node('span', '', r.label), node('strong', '', r.value));
      table.append(row);
    }
    card.append(table);
  }
  if (text.note) card.append(node('div', 'note', text.note));
  for (const [label, href] of text.links) {
    const a = link(label, href, 'ref');
    a.append(icon('ext'));
    card.append(a);
  }
  turn.append(card);
  const options = node('div', text.picker ? 'picker' : 'actions');
  for (const next of text.actions) {
    const b = btn('chip', () => ask(next));
    b.append(text.picker ? nameOf(next.course) : next.key === 'overview' ? nameOf(next.course) : nameOf(next.key));
    if (text.picker) b.append(icon('arrow'));
    options.append(b);
  }
  turn.append(options);
  log.append(turn);
  return text.pending || '';
}
function reveal() {
  if (!timeline.length) { log.scrollTop = 0; return; }
  const last = log.lastElementChild;
  log.scrollTop = Math.max(0, log.scrollHeight - log.clientHeight - Math.max(0, last.offsetHeight - log.clientHeight + 16));
}
function ask(req, raw = '') {
  if (timeline.length >= 24) { timeline.shift(); log.querySelector('.turn')?.remove(); }
  timeline.push([req, raw]);
  const pending = render(req, raw);
  state = { course: ['all', 'welcome'].includes(req.key) ? '' : req.course || '', pending, year: req.year || 0, previous: req.key };
  updateDesk();
  reveal();
  if (!mobile()) input.focus({ preventScroll: true });
}
function refresh() {
  panel.lang = language;
  lang.textContent = t('ગુજરાતી', 'English');
  lang.lang = t('gu', 'en');
  sub.textContent = t('AI Course Counselor', 'AI કોર્સ માર્ગદર્શક');
  accessible(launch, t('Ask Nakum AI about courses and fees', 'કોર્સ અને ફી વિશે પૂછો'));
  launchTitle.textContent = t('Ask Nakum', 'માહિતી પૂછો');
  launchSub.textContent = t('AI Admissions Guide', 'AI કોર્સ માર્ગદર્શક');
  accessible(lang, t('ગુજરાતીમાં વાંચો', 'Read in English'));
  accessible(reset, t('Start a new chat', 'નવી ચેટ'));
  accessible(closeBtn, t('Close chat', 'ચેટ બંધ કરો'));
  call.replaceChildren(icon('phone'), t('Call', 'કૉલ'));
  accessible(call, t('Call ', 'ફોન કરો ') + adviser.name + ' ' + adviser.label);
  accessible(wa, 'WhatsApp · ' + adviser.label);
  input.placeholder = t('Ask about a course or fee…', 'કોર્સ કે ફી વિશે પૂછો…');
  accessible(input, input.placeholder);
  accessible(send, t('Send question', 'પ્રશ્ન મોકલો'));
  accessible(log, t('Course conversation', 'કોર્સ વિશે વાતચીત'));
  log.replaceChildren();
  welcome();
  for (const turn of timeline) render(...turn);
  updateDesk();
  reveal();
}
entry.addEventListener('submit', e => {
  e.preventDefault();
  const raw = input.value.trim();
  if (!raw) { input.focus(); return; }
  input.value = '';
  const desired = /[\u0a80-\u0aff]/.test(raw) || roman.test(raw) ? 'gu' : /\b(what|who|which|where|how|can i|english|tell me|show me)\b/i.test(raw) ? 'en' : language;
  if (desired !== language) { language = desired; refresh(); }
  ask(parse(raw), raw);
});
panel.addEventListener('keydown', e => {
  if (e.key === 'Escape') { e.stopPropagation(); toggle(false); }
});
for (const event of ['wheel', 'touchmove']) panel.addEventListener(event, e => e.stopPropagation(), { passive: true });
window.visualViewport?.addEventListener('resize', () => { sizing(); if (!panel.hidden && dom.activeElement === input) reveal(); });
window.visualViewport?.addEventListener('scroll', sizing);
refresh();
})();
