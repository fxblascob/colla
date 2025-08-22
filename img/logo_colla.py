import matplotlib.pyplot as plt
from matplotlib.patches import Ellipse, Rectangle
import matplotlib.patheffects as path_effects

# Crear un nuevo lienzo
fig, ax = plt.subplots(figsize=(6, 6), dpi=100)
ax.set_xlim(0, 10)
ax.set_ylim(0, 10)
ax.axis('off')  # Ocultar los ejes

# Añadir el texto principal "369"
main_text = ax.text(5, 6, "369", fontsize=70, ha='center', va='center', color='red', fontweight='bold')
main_text.set_path_effects([path_effects.Stroke(linewidth=3, foreground='black'), path_effects.Normal()])

# Añadir el texto secundario "Colla Gastronómica"
secondary_text = ax.text(5, 4.5, "Colla Gastronómica", fontsize=20, ha='center', va='center', color='green', fontstyle='italic')
secondary_text.set_path_effects([path_effects.Stroke(linewidth=1, foreground='black'), path_effects.Normal()])

# Añadir el tenedor
fork_handle = Rectangle((4, 6.5), 0.2, 2.5, color='gray', ec='black')
fork_tines = [Rectangle((3.8 + 0.15 * i, 8.8), 0.1, 0.8, color='gray', ec='black') for i in range(4)]
ax.add_patch(fork_handle)
for tine in fork_tines:
    ax.add_patch(tine)

# Añadir la cuchara
spoon_bowl = Ellipse((6.5, 8.5), 1, 1.5, color='gray', ec='black')
spoon_handle = Rectangle((6.4, 6.5), 0.2, 2, color='gray', ec='black')
ax.add_patch(spoon_bowl)
ax.add_patch(spoon_handle)

# Guardar la imagen
file_path = "/mnt/data/colla_gastronomica_369_logo_v3.png"
plt.savefig(file_path, bbox_inches='tight')
plt.show()

file_path
