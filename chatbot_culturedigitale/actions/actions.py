from typing import Any, Text, Dict, List
from rasa_sdk import Action, Tracker
from rasa_sdk.executor import CollectingDispatcher
import random

class ActionRecommendCourse(Action):
    def name(self) -> Text:
        return "action_recommend_course"

    def run(self, dispatcher: CollectingDispatcher,
            tracker: Tracker,
            domain: Dict[Text, Any]) -> List[Dict[Text, Any]]:
        
        # Liste de recommandations possibles
        recommendations = [
            "Je vous recommande de commencer par notre cours sur la sécurité informatique pour protéger vos données.",
            "Le cours sur la gestion des fichiers est parfait pour organiser votre espace de travail numérique.",
            "Si vous débutez, je suggère le cours sur la culture digitale pour comprendre les bases.",
            "Le cours sur Microsoft Word est excellent pour maîtriser le traitement de texte professionnel.",
            "Pour gérer vos données, je recommande le cours sur Microsoft Excel."
        ]
        
        # Choisir une recommandation aléatoire
        recommendation = random.choice(recommendations)
        dispatcher.utter_message(text=recommendation)
        
        return []

class ActionSearchCourse(Action):
    def name(self) -> Text:
        return "action_search_course"

    def run(self, dispatcher: CollectingDispatcher,
            tracker: Tracker,
            domain: Dict[Text, Any]) -> List[Dict[Text, Any]]:
        
        # Récupérer le terme de recherche depuis l'entité
        search_term = next(tracker.get_latest_entity_values("search_term"), None)
        
        if search_term:
            # Dictionnaire de correspondances pour les recherches
            course_matches = {
                "excel": "Notre cours Microsoft Excel couvre les formules, graphiques et tableaux croisés dynamiques. Consultez la section 'Suite Office'.",
                "word": "Le cours Microsoft Word vous apprend la mise en page, les styles et la création de documents professionnels. Section 'Suite Office'.",
                "powerpoint": "Créez des présentations percutantes avec notre cours PowerPoint. Animations, transitions et design professionnel inclus !",
                "sécurité": "Nos cours de sécurité informatique couvrent la cybersécurité, la protection des données et les bonnes pratiques.",
                "cybersécurité": "Apprenez à protéger vos données avec nos formations en cybersécurité et sécurité informatique.",
                "cloud": "Découvrez le cloud computing : stockage en ligne, Google Drive, Dropbox, OneDrive et partage sécurisé.",
                "fichiers": "Le cours de gestion des fichiers vous aide à organiser efficacement vos documents numériques.",
                "dossiers": "Apprenez à structurer et organiser vos dossiers avec notre cours de gestion des fichiers.",
                "numérique": "Explorez tous nos cours sur la culture digitale et les compétences numériques essentielles.",
                "digital": "Notre programme complet de culture digitale couvre tous les aspects du numérique moderne."
            }
            
            # Rechercher une correspondance
            search_lower = search_term.lower()
            response = None
            
            for key, value in course_matches.items():
                if key in search_lower:
                    response = f"🔍 Résultat pour '{search_term}' :\n{value}"
                    break
            
            if not response:
                response = f"Je n'ai pas trouvé de cours spécifique pour '{search_term}'. Consultez notre catalogue complet dans la section 'Cours' ou demandez-moi des recommandations !"
            
            dispatcher.utter_message(text=response)
        else:
            dispatcher.utter_message(text="Quel cours recherchez-vous ? Par exemple : Excel, Word, sécurité informatique, cloud computing...")
        
        return []