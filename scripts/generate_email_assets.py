from pathlib import Path
from PIL import Image, ImageDraw

out = Path('public/email-assets')
out.mkdir(parents=True, exist_ok=True)

def logo(path, width, height, speed_color):
    image = Image.new('RGBA', (width, height), (0, 0, 0, 0))
    draw = ImageDraw.Draw(image)
    sx, sy = width / 96, height / 64
    def pts(values):
        return [(int(x * sx), int(y * sy)) for x, y in values]
    navy = '#06214c'
    for values in [[(5,24),(18,20)], [(3,31),(20,26)], [(6,38),(21,34)], [(11,44),(22,41)]]:
        draw.line(pts(values), fill=speed_color, width=max(2, int(3*sx)))
    envelope = pts([(26,13),(82,13),(82,49),(26,49),(26,13)])
    draw.polygon(envelope, fill='#ffcf00', outline=navy)
    draw.line(pts([(26,15),(54,35),(82,15)]), fill=navy, width=max(2, int(4*sx)))
    draw.line(pts([(26,47),(45,31)]), fill=navy, width=max(2, int(3*sx)))
    draw.line(pts([(82,47),(63,31)]), fill=navy, width=max(2, int(3*sx)))
    image.save(path, 'PNG', optimize=True)

logo(out / 'email-logo-header.png', 688, 464, '#06214c')
logo(out / 'email-logo-footer.png', 496, 328, '#ffcf00')

right = Image.new('RGB', (1040, 816), '#ffcf00')
draw = ImageDraw.Draw(right)
draw.polygon([(280, 816), (416, 816), (864, 0), (728, 0)], fill='#06214c')
draw.polygon([(480, 816), (1040, 816), (1040, 0), (928, 0)], fill='#06214c')
right.save(out / 'email-header-diagonal.png', 'PNG', optimize=True)

wave = Image.new('RGB', (2560, 152), '#eef2f7')
draw = ImageDraw.Draw(wave)
yellow = [(0, 16), (400, 60), (920, 96), (1520, 92), (1920, 60), (2560, 0), (2560, 152), (0, 152)]
navy = [(1620, 152), (2080, 116), (2560, 0), (2560, 152)]
draw.polygon(yellow, fill='#ffcf00')
draw.polygon(navy, fill='#06214c')
wave.save(out / 'email-footer-wave.png', 'PNG', optimize=True)
