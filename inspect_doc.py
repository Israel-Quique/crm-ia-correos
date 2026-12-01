from docx import Document
p = r'C:\Users\israe\OneDrive\Desktop\Pasantia\ProyectoRev1.docx'
d = Document(p)
print('paras', len(d.paragraphs))
for i, x in enumerate(d.paragraphs):
    t = x.text.strip()
    if t and (t.lower().startswith('marco') or t.startswith('1.') or t.startswith('2.') or 'sistema' in t.lower()):
        print(i, repr(t[:500]))
