import mysql.connector
import unicodedata

conn = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="sae"
)
cursor = conn.cursor()

def supprimer_accents(texte):
    return ''.join(
        c for c in unicodedata.normalize('NFD', texte)
        if unicodedata.category(c) != 'Mn'
    )

def generer_email(nom, prenom):
    # Supprimer accents et mettre en minuscules
    nom_clean    = supprimer_accents(nom.lower().strip())
    prenom_clean = supprimer_accents(prenom.lower().strip())

    # Remplacer espaces et tirets dans le prénom par underscore
    prenom_clean = prenom_clean.replace(' ', '_').replace('-', '_')

    # Nettoyer caractères spéciaux
    nom_clean    = nom_clean.replace(' ', '-').replace("'", '')
    prenom_clean = prenom_clean.replace("'", '')

    return f"{prenom_clean}.{nom_clean}@univ-fcomte.fr"

# Récupérer tous les étudiants
cursor.execute("SELECT id_etudiant, nom, prenom FROM etudiant")
etudiants = cursor.fetchall()

for id_etudiant, nom, prenom in etudiants:
    email = generer_email(nom, prenom)
    cursor.execute(
        "UPDATE etudiant SET email = %s WHERE id_etudiant = %s",
        (email, id_etudiant)
    )
    print(f"✅ {prenom} {nom} → {email}")

conn.commit()
cursor.close()
conn.close()
print("Terminé !")