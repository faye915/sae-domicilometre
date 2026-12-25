import pandas as pd
import mysql.connector

conn = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="sae"
)
cursor = conn.cursor()

# Lire le CSV des étudiants
df = pd.read_csv('adresses_eleves.csv', sep=';', encoding='latin-1')

for _, row in df.iterrows():
    nom    = str(row['Nom']).strip().upper()
    prenom = str(row['Prénom']).strip().capitalize()
    cp_p   = str(row['Code postal']).strip()[:5]   if pd.notna(row['Code postal'])   else None
    cp_s   = str(row['Code postal 2']).strip()[:5] if pd.notna(row['Code postal 2']) else None

    if nom == 'NAN' or prenom == 'NAN':
        continue

    # Trouver id_ville principale
    idDP = None
    if cp_p:
        cursor.execute("SELECT id_ville FROM ville WHERE cp = %s LIMIT 1", (cp_p,))
        res = cursor.fetchone()
        if res: idDP = res[0]

    # Trouver id_ville secondaire
    idDS = None
    if cp_s and cp_s != 'NAN':
        cursor.execute("SELECT id_ville FROM ville WHERE cp = %s LIMIT 1", (cp_s,))
        res = cursor.fetchone()
        if res: idDS = res[0]

    # Mettre à jour l'étudiant
    cursor.execute("""
        UPDATE etudiant 
        SET idDP = %s, idDS = %s 
        WHERE nom = %s AND prenom = %s
    """, (idDP, idDS, nom, prenom))

    if cursor.rowcount == 0:
        print(f"⚠️ Étudiant non trouvé : {nom} {prenom}")
    else:
        print(f"✅ {nom} {prenom} → idDP={idDP} idDS={idDS}")

conn.commit()
cursor.close()
conn.close()
print("Terminé !")